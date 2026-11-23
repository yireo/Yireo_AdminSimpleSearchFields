# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.9] - 23 November 2026
### Fixed
- Document ACL resources and rename grid labels
- Declare Magento module dependencies used by controllers and templates
- Render admin scripts through SecureHtmlRenderer and drop inline event handlers
- Return a generic message for any repository error in preview controllers
- Drop redundant route ordering and exclude dev files from package
- Replace global getData() function in grid template with a closure
- Cap limit, page and search length and escape LIKE wildcards
- Render preview label as text and encode request parameters
- Require admin authentication and ACL on simple_search controllers
- Escape output in adminhtml templates
- Make as abandoned
- Add deprecation notice
- Add README.md
- Update MODULE.json
- Fix framework wildcard dep
- Add PHP 8.4

### Removed
- Remove PHP 8.1 support, add PHP 8.5 support
