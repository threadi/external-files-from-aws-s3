# Changelog

## [2.2.0] - unreleased

### Added

- Added more steps in the connection test for the report of External Files in Media Library 7.0.0: it names whether the storage is not reachable, the login is wrong or a permission is missing, and checks the download of files.
- Added signature for each release on GitHub: External Files in Media Library 7.0.0 or newer only installs and updates this extension, if it is valid.

### Changed

- PHP Unit tests keep the debug mode and the settings for all test classes with WordPress 7.2

## [2.1.0] - 05.12.2026

### Added

- Added the directories of files relative to their external source, for the folder structure in folder plugins of External Files in Media Library 6.1.0
- Added support for the option to synchronize subdirectories of External Files in Media Library 6.1.0: folders keep their subfolders by default, without subfolders only the files directly in the folder are synchronized
- Added the logos of the services to the media dialog of External Files in Media Library 6.1.0, with a square icon of Cloudflare R2
- Added signed requests (AWS Signature Version 4) for all files: files, which are not saved privately, are also loaded via the S3 API (e.g. for the proxy, the image sizes and the synchronization), with fallback to the request without signature, if the signed request fails
- Added hook "efmlawss3_sign_requests" to disable the signed requests

### Changed

- Renamed the option "Save files privately" to "Prevent direct access at the source" in the texts, like in External Files in Media Library 6.1.0
- Compatible with PHP 8.6

## [2.0.0] - 22.11.2026

### Added

- Added S3-compatible storage with own endpoint (e.g. MinIO, Garage, Ceph)
- Added presets for Hetzner, IONOS, OVHcloud, Scaleway and Wasabi
- Added optional public URL or custom domain for S3-compatible storages, Backblaze B2 and DigitalOcean Spaces
- Added Amazon CloudFront support, also for private buckets, with optional cache invalidation
- Added migration from other offload plugins via the quickstart
- Added export of image sizes and original images
- Added private files for all platforms
- Added folder structure for exported files
- Added header "Cache-Control" for exported files
- Added check for existing files before the export
- Added credentials and settings via constants, also for several connections
- Added setup help "Where do I find these details?" incl. IAM policy
- Added connection test for all platforms, naming missing permissions
- Added detailed log entries for failed requests
- Added abort of interrupted multipart uploads
- Added links to the web interfaces of the platforms
- Added import of large folders file by file, also in the background
- Added option to send checksums only if required
- Added search terms for the command palette
- Added new hooks
- Added documentation of the permissions
- Added integration tests with a real S3 server

### Changed

- Now requires External Files in Media Library 6.0.0 or newer
- Folders are imported including their subfolders
- Removed the setting "Max. files to load during import per iteration"
- The connection test uses the one of External Files in Media Library
- Encrypted values are bound to their purpose
- Optimized the option for auto-updates
- Updated German translations

### Fixed

- Fixed only the first 1,000 files of a bucket being used
- Fixed missing content type of exported files ("binary/octet-stream")
- Fixed high memory usage during the export of large files
- Fixed files remaining in the bucket after a failed export
- Fixed delivery of private files to visitors and users without the capability for the platform
- Fixed synchronization of buckets with custom domain (e.g. Cloudflare R2)
- Fixed import and export without permission to read object ACLs
- Fixed custom domain of Cloudflare R2 in user-specific mode
- Fixed directory listing of

## [1.2.1] - 24.10.2026

### Changed

- Updated translations

## [1.2.0] - 24.20.2026

### Added

- Added logo for Backblaze and Digital Ocean Spaces
- Added PHP Unit Tests

### Changed

- Renamed all "backplaze" to "backblaze"
- Mark as compatible with WordPress 7.2

### Fixed

- Fixed removal of the authorization header for HTTP requests to other sources if Backblaze S3, Cloudflare R2 or DigitalOcean Spaces is enabled
- Fixed import of subdirectories in AWS S3
- Fixed detection of deeper subdirectories in directory listing
- Fixed missing region setting for Backblaze S3 in user-specific mode
- Fixed EU storage setting for Cloudflare R2 not being used in global mode
- Fixed detection of DigitalOcean Spaces URLs for content type and mime type checks
- Fixed wrong documentation link for DigitalOcean Spaces credentials
- Fixed wrong label for DigitalOcean Spaces region NYC3
- Fixed file version for enqueued styles if WP_DEBUG is disabled

## [1.1.1] - 22.10.2026

### Changed

- Detect the real mime-type if some octet-stream is coming from the platform
- Updated dependencies

## [1.1.0] - 30.08.2026

### Changed

- Use your custom domain for Cloudflare R2 to use external hosted files there
- Allow switching hostings for Cloudflare R2 if custom domain is used for the files

### Fixed

- Fixed missing crypt for global Cloudflare R2 bucket setting
- Fixed wrong internal names for Digital Ocean Spaces and Cloudflare R2

## [1.0.5] - 16.08.2026

### Changed

- Now requires PHP 8.2 or newer
- Compatibility with WordPress 7.1
- Updates translations

## [1.0.4] - 06.05.2026

### Changed

- Updated dependencies

### Fixed

- Fixed missed running during automatic synchronization

## [1.0.3] - 26.04.2026

### Changed

- Set compatibility with WordPress 7.0

### Fixed

- Fixed error with missing library in release
- Fixed wrong version to check for updates

## [1.0.2] - 29.03.2026

### Added

- Added translations for all 5 german language packages in WordPress

### Changed

- Updated translations

### Fixed

- Fixed wrong used text domain

## [1.0.1] - 29.03.2026

### Changed

- Updated the settings library

## [1.0.0] - 14.01.2026

- Initial release
