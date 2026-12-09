# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.1] - 09 December 2026
### Added
- Security advisories (OSV) for the XSS and missing admin ACL issues that were fixed in 1.0.9

## [1.1.0] - 02 December 2026
### Fixed
- Search grids rendered an empty page, because they used the non-core admin-blank page layout; they now use the core admin-empty layout
- Search button no longer submits a surrounding form
- Cap the page parameter of search grids
- Validate the field_id and modal_id request parameters of search grids (also rejecting a trailing newline)
- Only render allow-listed columns in search grids; custom FieldInterface implementations need to add getAllowedGridFields()
- Customer preview endpoint only returns the preview text; the keys firstname, lastname, name and email are dropped (breaking)

### Removed
- Debug link, unused simple_search_base layout handle and unused window.yireoAdminSimpleSearchFields script (field styles moved to a CSS file)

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
