# 详情页模块系统阶段说明

## 当前已经完成

### 1. 分类模板配置

详情页已经通过 `config/resource-templates.js` 做了基础配置化。

目前每个分类会得到：

- `listConfig`：控制列表页模板、加载方式、每页数量、搜索条件。
- `detailConfig`：控制详情页模板、阅读模式、左侧主体模块、右侧小组件。

默认配置：

```js
detailConfig: {
  template: 'marketplace',
  contentMode: 'chapters',
  readerMode: null,
  sections: ['summary', 'comments', 'related'],
  mainModules: [],
  sidebar: []
}
```

实际默认会按详情模板自动补齐：

- `marketplace`：源码、游戏、应用这类下载详情。
- `serial`：小说、漫画、动漫这类连载详情。
- `article`：图文/公告详情。
- `forum`：社区帖子详情。

### 2. 左侧主体模块

左侧主体内容已经抽成 `DetailContentModules.vue`。

现在支持这些模块：

- `screenshots`：资源预览图。
- `fileTree`：文件目录。
- `intro`：资源介绍。
- `install`：安装与部署步骤。
- `pricing`：定价信息。
- `serialDirectory`：章节/剧集列表。
- `plainList`：普通文字清单。
- `textNumberList`：彩色序号纯文字列表。
- `rankedList`：数字排行/亮点列表。

目前默认左侧只放主体内容：

```js
mainModules: ['screenshots', 'fileTree', 'intro', 'install']
```

小说、漫画、动漫默认：

```js
mainModules: ['pricing', 'serialDirectory']
```

### 3. 右侧小组件

右侧已经变成可配置小组件区域。

源码/游戏/应用默认右侧：

```js
sidebar: [
  'toc',
  'actions',
  'purchase',
  'seller',
  'plainList',
  'textNumberList',
  'rankedList',
  'related'
]
```

小说/漫画/动漫默认右侧：

```js
sidebar: [
  'toc',
  'actions',
  'plainList',
  'textNumberList',
  'related'
]
```

已经有的小组件：

- `toc`：内容目录，根据左侧 `mainModules` 自动生成。
- `actions`：点赞、收藏、分享。
- `purchase`：购买/价格区域。
- `seller`：资源发布者。
- `plainList`：普通文字清单。
- `textNumberList`：彩色序号纯文字列表。
- `rankedList`：数字排行小组件。
- `related`：相关推荐。

### 4. 分享弹窗

`DetailQuickActions.vue` 已经支持分享弹窗。

目前弹窗包含：

- 资源封面。
- 资源标题。
- 分享说明。
- 当前页面链接。
- 模拟二维码样式。
- 复制链接按钮。

后续接真实后端时，可以替换为真实二维码接口或前端二维码库。

### 5. 滚动挤压修复

右侧滚动挤压问题已经处理：

- 只保留侧栏容器 sticky。
- 目录卡片不再单独 sticky。
- 两栏布局增加 `min-width: 0`、固定侧栏宽度和中屏断点。
- 右侧小组件压缩为适合侧栏的紧凑样式。

## 当前目录结构

核心文件：

```txt
config/resource-templates.js
components/resource/detail/templates/MarketplaceDetail.vue
components/resource/detail/templates/SerialDetail.vue
components/resource/detail/marketplace/MarketplaceSidebar.vue
components/resource/detail/shared/DetailContentModules.vue
components/resource/detail/shared/DetailModuleCard.vue
components/resource/detail/shared/DetailContentToc.vue
components/resource/detail/shared/DetailQuickActions.vue
components/resource/detail/shared/DetailPlainListModule.vue
components/resource/detail/shared/DetailTextNumberListModule.vue
components/resource/detail/shared/DetailNumberedListModule.vue
```

## 后台配置建议

后台分类表建议预留这些字段：

```js
{
  listTemplate: 'marketplace',
  detailTemplate: 'marketplace',
  readerTemplate: null,
  loadMode: 'pagination',
  pageSize: 20,
  mainModules: ['screenshots', 'fileTree', 'intro', 'install'],
  sidebarModules: ['toc', 'actions', 'purchase', 'seller', 'related']
}
```

模块数据建议单独存：

```js
{
  moduleKey: 'textNumberList',
  title: '购买说明',
  enabled: true,
  sort: 20,
  props: {
    items: []
  }
}
```

这样后期用户在后台拖拽时，只需要修改：

- 是否启用。
- 排序。
- 模块标题。
- 模块内容。
- 展示位置：左侧主体或右侧小组件。

## 下一步该做什么

### 1. 做模块配置预览页

建议做一个后台雏形页面，用来模拟：

- 左侧可用模块列表。
- 中间详情页主体模块排序。
- 右侧小组件排序。
- 开关启用/停用。

先不接接口，也可以先用本地 mock 数据。

### 2. 完善模块数据结构

现在模块只是 UI 组件，下一步要统一 props 结构。

例如：

```js
{
  key: 'plainList',
  title: '内容清单',
  props: {
    items: ['完整源码', '部署文档']
  }
}
```

否则后期后台接入时，每个组件的数据格式会散。

### 3. 详情页权限继续细化

小说、漫画、动漫已经有阅读收费提示基础逻辑。

后续还需要：

- 购买整本。
- 单章购买。
- VIP 免费。
- 试看时长。
- 登录后回到原阅读位置。
- 已购买内容直接阅读。

### 4. 文件目录接真实上传解析

源码类资源后续要接：

- 上传压缩包。
- 自动解析目录。
- 存储文件树。
- 可选择是否公开部分目录。
- 支持百度网盘、对象存储、直链下载。

### 5. 分享弹窗升级为真实海报

当前是 UI 原型。

后续可以做：

- 真实二维码。
- 保存分享图。
- 用户头像/站点 Logo。
- 海报背景模板。
- 分享统计。

## 当前注意点

- 不建议把所有内容都硬写在详情页模板里。
- 列表页模板、详情页模板、阅读页模板应该继续分开。
- 左侧主体模块和右侧小组件应该共用同一套模块注册表。
- 后台最终应该控制模块启用、排序、标题和内容。
- 当前不要急着做真实接口，先把配置结构稳定下来更重要。
