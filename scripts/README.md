# scripts/ —— 部署与运维脚本（本地 Git Bash 执行）

> 前置：`ssh` 别名用来部署（脚本里可用 `SSH_HOST` 覆盖）；本地有 node/npm.cmd 与 tar/scp/curl。备份统一落服务器 `/www/wwwroot/backups/`。
> 每个脚本执行完都会打印回滚路径。**先审后跑**：改动落库、审阅通过后再部署。

| 脚本 | 用途 | 常用命令 |
|---|---|---|
| `deploy_web.sh` | 构建 `frontend/web` → 部署 `.output` → 重启 `WEB_SERVICE` 后自动冒烟 | `bash scripts/deploy_web.sh`（`--no-build` 跳过构建） |
| `deploy_backend.sh` | 构建 `frontend/admin` → 覆盖 `public/backend` → tar 上传（**index.html 最后落位**，无缝切换）→ `git add -f -u` | `bash scripts/deploy_backend.sh`（`--no-build` 跳过构建） |
| `deploy_php.sh` | PHP 文件同步：上传到 `/tmp` 先用服务器 PHP 8.2 `php -l`，**全部通过才落位** → 服务器先备份原件 → `kill -USR2` 清 opcache | `bash scripts/deploy_php.sh app/common.php ...`（`--dry` 只看动作） |
| `smoke.sh` | 反爬三步冒烟（见 `docs/topics/anti-scrape-token.md`）+ `/backend/` 探活 | `bash scripts/smoke.sh` |
| `backup_db.sh` | `mysqldump`（密码取容器 env，不入仓库）→ `/www/wwwroot/backups/connector_shopping/database/`，含 gzip 完整性校验 | `bash scripts/backup_db.sh`（整库）或 `bash scripts/backup_db.sh 表名...`（首跑先用小表） |
| `cert_deploy_guard.sh` | 宝塔续期后补部署：比对 `vhost/letsencrypt` 与 `vhost/cert` 的到期时间，源证书更新且包含站点主域名才复制并 `httpd -k graceful`（绕开宝塔 YR1/YR2 签发者误判导致的不部署） | 由服务器 crontab 每天 12:10 执行；手工跑：`bash scripts/cert_deploy_guard.sh` |

## 回滚速查
- `deploy_web.sh`：服务器 `frontend-web-deploy` 目录里有 `.output.old`（上一版整目录）＋ `backups/frontend_web/output_before_*.tar.gz`；还原后 `systemctl restart $WEB_SERVICE`。
- `deploy_backend.sh`：历史 chunk 从不删除，回滚只需把 `backups/connector_shopping/backend_static/` 里备份的旧 `index.html` 覆盖回去（它引用的旧 chunk 都还在）。
- `deploy_php.sh`：`/tmp/php_deploy_last_backup` 记录最近一次备份目录（`backups/php_before_<ts>/`），覆盖回去 + `kill -USR2`。
- `backup_db.sh`：只增不删，无回滚概念。
- `cert_deploy_guard.sh`：每次覆盖前把目标证书备份到 `/www/wwwroot/backups/cert_guard/<站点>/`，把该目录里的 `fullchain.pem.<时间戳>` / `privkey.pem.<时间戳>` 覆盖回 `vhost/cert/<站点>/` 再 `httpd -k graceful` 即可回滚。
