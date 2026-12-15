/**
 * 启动 Nuxt 开发服务器，并在端口被占用时自动递增。
 *
 * 默认从 3000 开始，最多向后找 20 个端口，绑定 127.0.0.1。
 * 可用环境变量覆盖：PORT=3100 HOST=0.0.0.0 npm run dev
 * 显式传参时保持原有语义：npm run dev -- --port 3000（指定的端口不会递增）
 */
import { createServer } from 'node:net'
import { spawn } from 'node:child_process'
import { existsSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { dirname, join } from 'node:path'

const projectRoot = join(dirname(fileURLToPath(import.meta.url)), '..')

function parseArgs(args) {
  const forwarded = []
  let port
  let host

  for (let i = 0; i < args.length; i++) {
    const arg = args[i]
    if (arg === '--port' || arg === '-p') {
      port = Number(args[++i])
    } else if (arg.startsWith('--port=')) {
      port = Number(arg.slice(7))
    } else if (arg === '--host' || arg === '-h') {
      host = args[++i]
    } else if (arg.startsWith('--host=')) {
      host = arg.slice(7)
    } else {
      forwarded.push(arg)
    }
  }

  return { port, host, forwarded }
}

function isPortFree(port, host) {
  return new Promise((resolve) => {
    const server = createServer()
    server.unref()
    server.once('error', (error) => resolve(error.code !== 'EADDRINUSE'))
    server.listen({ port, host, exclusive: true }, () => {
      server.close(() => resolve(true))
    })
  })
}

async function pickPort(start, host) {
  const limit = 20
  for (let port = start; port < start + limit; port++) {
    if (await isPortFree(port, host)) {
      return { port, skipped: port - start }
    }
  }
  throw new Error(`从 ${start} 开始的 ${limit} 个端口都被占用了，请先释放端口或指定 --port`)
}

const { port: argPort, host: argHost, forwarded } = parseArgs(process.argv.slice(2))
const host = argHost || process.env.HOST || '127.0.0.1'
const startPort = argPort || Number(process.env.PORT) || 3000

let port = startPort
if (!argPort) {
  const picked = await pickPort(startPort, host)
  port = picked.port
  if (picked.skipped > 0) {
    console.log(`\n  ⚠  端口 ${startPort} 已被占用，自动切换到 ${port}\n`)
  }
} else if (!(await isPortFree(argPort, host))) {
  console.error(`\n  ✗ 端口 ${argPort} 已被占用（--port 为强制指定，不会自动递增）\n`)
  process.exit(1)
}

const nuxtBin = join(projectRoot, 'node_modules', 'nuxt', 'bin', 'nuxt.mjs')
if (!existsSync(nuxtBin)) {
  console.error('没有找到 nuxt，请先执行 npm install')
  process.exit(1)
}

const child = spawn(
  process.execPath,
  [nuxtBin, 'dev', '--port', String(port), '--host', host, ...forwarded],
  { cwd: projectRoot, stdio: 'inherit', env: process.env }
)

child.on('exit', (code) => process.exit(code ?? 0))
for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => child.kill(signal))
}
