# Changelog

All notable changes to `docker-for-laravel` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2024-11-03

### Added
- Initial release of Docker for Laravel package
- Complete Docker setup with PHP 8.3, PostgreSQL 16, and Nginx
- Laravel service provider with Artisan commands
- Database synchronization tools
- Production deployment scripts
- Automatic port detection
- Permission management for Laravel storage
- Comprehensive documentation

### Features
- `php artisan docker:init` - Initialize Docker environment
- `php artisan docker:start` - Start Docker containers
- `php artisan docker:stop` - Stop Docker containers
- `php artisan docker:rebuild` - Rebuild Docker containers
- `php artisan docker:shell` - Access PHP container shell
- `php artisan docker:db-shell` - Access database shell
- `php artisan docker:artisan {command}` - Run Laravel artisan commands in container
- `php artisan docker:deploy-prod` - Deploy to production
- `php artisan docker:sync-db` - Synchronize databases

### Changed
- N/A (initial release)

### Deprecated
- N/A (initial release)

### Removed
- N/A (initial release)

### Fixed
- N/A (initial release)
