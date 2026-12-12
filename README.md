## dssast.cn

本仓库维护 DSSAST 网站的 WordPress 主题和插件。

### 目录结构

```text
dssast.cn/
├── .github/workflows/       # CI/CD 配置
├── playground/              # 本地测试配置及数据
├── plugins/
│   ├── dssast-cms/
│   └── dssast-core/
└── themes/
    └── dssast/              # 站点主题
        └── src/             # SCSS 和 JavaScript 源码
```

### 本地调试

在 Node.js 22 和 npm 环境下，在仓库根目录运行以下命令：

```sh
npm run start
```

等终端显示 `[wp] Ready!` 后，打开 <http://127.0.0.1:3000/>。这个地址由 BrowserSync 转发到 Playground，并在文件更新时通知浏览器。`npm run serve` 可以单独在 `9400` 启动 Playground。

日常预览使用项目下的 `.playground-data/wordpress/` 保存 WordPress、SQLite 数据库和上传文件，该目录已加入 Git 忽略。重启服务会保留后台新增、编辑、移入回收站及恢复的内容，不再自动清空数据库或重新导入示例。首次启动仅创建栏目页面入口，不发布示例文章或赛事。

管理员打开 <http://127.0.0.1:3000/wp-admin/admin.php?page=dssast-view-events>，即可在“赛事管理”中新增、编辑、发布或移入回收站。赛事首页、列表和详情均读取 WordPress 数据库，只有已发布、无密码的赛事会出现在列表中。

如需从仓库的虚构测试内容查看演示，先停止当前服务，再运行 `npm run demo`。该模式使用独立临时站点，不读写日常预览的持久化数据库。

| 修改内容 | 操作 |
| --- | --- |
| PHP | 保存后浏览器自动刷新 |
| SCSS | Sass 自动重新编译，浏览器自动刷新 |
| JavaScript | 运行 `npm run build:theme`，构建完成后浏览器自动刷新 |
| 新增插件/其他 | 重启 Playground |

### CI/CD

推送到 `main` 分支时，GitHub Actions 会自动构建主题前端代码，并通过 SSH 部署到服务器，无需手动操作生产环境。

### 科协信箱

访问 `/mailbox/` 可匿名提交意见，无需登录或填写姓名、联系方式。来信保存在数据库中，默认仅管理员可见，不提供公开文章链接或 REST 接口。

后台“科协信箱”（或“内容管理”中的入口）可查看原文、填写整理后的问题和答复。勾选“在前台公开这条问答”并保存后，前台才会展示；取消勾选可撤下问答，移入回收站后可恢复为待处理。原始来信始终不直接展示到前台。公开列表按最近更新时间排列，每页 10 条。

CMS 插件升级后会自动创建一次“科协信箱”页面，不需要导入示例数据。提交接口有表单校验、诱捕字段和每个来源一分钟一次的频率限制；来信不关联账号，也不保存来源 IP。站点服务器自身的访问日志仍由部署环境管理。
