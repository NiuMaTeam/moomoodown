export function checkStorageCompatibility() {
  try {
    const key = '__moodown_admin_storage_check__'
    localStorage.setItem(key, '1')
    localStorage.removeItem(key)
    return true
  } catch {
    return false
  }
}
