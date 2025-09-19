# API Mocker 开发流程指南

## 项目概述

API Mocker 是一个 Laravel 扩展包，用于 API 场景编排和测试工具，帮助开发者快速验证真实业务流程。

## 技术栈

- **后端**: Laravel 10+ Package
- **前端**: Inertia.js + Vue 3 + TypeScript
- **测试**: PHPUnit
- **依赖管理**: Composer

## 项目结构

```
apimocker/
├── composer.json           # Composer 配置和依赖
├── config/
│   └── apimocker.php      # 包配置文件
├── database/              # 数据库迁移和 Seeders
├── resources/
│   └── js/
│       └── app.ts         # 前端 TypeScript 入口
├── routes/
│   └── web.php            # Web 路由定义
├── src/
│   ├── Http/              # 控制器和中间件
│   ├── Models/            # Eloquent 模型
│   ├── Providers/         # 服务提供者
│   ├── Services/          # 业务逻辑服务
│   └── Support/           # 辅助工具类
├── stubs/                 # 代码生成模板
└── tests/                 # 单元测试和功能测试
    ├── Feature/           # 功能测试
    └── Unit/              # 单元测试
```

## 开发环境搭建

### 1. 克隆项目

```bash
git clone <repository-url>
cd apimocker
```

### 2. 安装依赖

```bash
# 安装 PHP 依赖
composer install

# 如果需要前端构建，确保在宿主 Laravel 项目中安装 npm 依赖
# npm install
```

### 3. 配置环境

在使用此包的 Laravel 项目中：

```php
// config/app.php
'providers' => [
    // ...
    ApiMocker\Providers\ApiMockerServiceProvider::class,
],
```

## 开发工作流

### 1. 功能开发

#### 后端开发
- 在 `src/` 目录下创建相应的类文件
- 遵循 Laravel 包开发最佳实践
- 使用 PSR-4 自动加载规范

#### 前端开发
- 在 `resources/js/` 目录下开发 Vue 组件
- 使用 TypeScript 进行类型安全开发
- 通过 Inertia.js 与后端通信

#### 路由定义
- 在 `routes/web.php` 中定义路由
- 使用中间件进行权限控制

### 2. 测试驱动开发

#### 运行测试
```bash
# 运行所有测试
vendor/bin/phpunit

# 运行特定测试
vendor/bin/phpunit tests/Unit/SpecificTest.php

# 生成测试覆盖率报告
vendor/bin/phpunit --coverage-html coverage/
```

#### 测试编写规范
- **单元测试**: 测试单个类或方法的功能
- **功能测试**: 测试完整的功能流程
- 测试文件命名: `ClassName + Test.php`
- 测试方法命名: `test + 描述性名称`

### 3. 代码质量控制

#### 代码风格
```bash
# 使用 PHP CS Fixer (如果配置)
vendor/bin/php-cs-fixer fix

# 或使用 Laravel Pint (推荐)
vendor/bin/pint
```

#### 静态分析
```bash
# 使用 PHPStan (如果配置)
vendor/bin/phpstan analyse
```

## 数据库开发

### 迁移文件
```bash
# 在宿主项目中发布迁移
php artisan vendor:publish --provider="ApiMocker\Providers\ApiMockerServiceProvider" --tag="migrations"

# 运行迁移
php artisan migrate
```

### 模型开发
- 在 `src/Models/` 目录下创建 Eloquent 模型
- 遵循 Laravel 模型命名约定

## 发布和部署

### 1. 包发布准备

#### 版本标记
```bash
# 创建版本标签
git tag -a v1.0.0 -m "Release version 1.0.0"
git push origin v1.0.0
```

#### 资源发布
在宿主项目中发布包资源：
```bash
# 发布配置文件
php artisan vendor:publish --provider="ApiMocker\Providers\ApiMockerServiceProvider" --tag="config"

# 发布前端资源
php artisan vendor:publish --provider="ApiMocker\Providers\ApiMockerServiceProvider" --tag="assets"
```

### 2. 文档更新

- 更新 `README.md` 
- 维护版本变更日志
- 更新 API 文档

## 调试和故障排除

### 日志调试
```php
// 在代码中添加调试日志
\Log::debug('API Mocker: ', ['data' => $data]);
```

### 常见问题

#### 服务提供者未注册
确保在 `config/app.php` 中正确注册服务提供者

#### 路由冲突
检查路由前缀和中间件配置

#### 前端资源未加载
确保正确发布了前端资源并配置了构建流程

## 贡献指南

### 分支策略
- `main`: 稳定版本分支
- `develop`: 开发分支
- `feature/*`: 功能开发分支
- `hotfix/*`: 热修复分支

### Pull Request 流程
1. Fork 项目并创建功能分支
2. 编写代码和测试
3. 确保所有测试通过
4. 提交 Pull Request
5. 代码审查和合并

### 代码提交规范
```
type(scope): description

- feat: 新功能
- fix: 修复
- docs: 文档
- style: 格式化
- refactor: 重构
- test: 测试
- chore: 构建工具
```

## 环境要求

- PHP >= 8.1
- Laravel >= 10.0
- Composer
- MySQL/PostgreSQL (用于数据存储)

## 支持和反馈

如遇到问题或需要帮助，请：
1. 查看文档和常见问题
2. 在 GitHub Issues 中搜索相关问题
3. 创建新的 Issue 并提供详细信息

## 许可证

MIT License - 详见 LICENSE 文件