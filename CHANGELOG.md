# Changelog

All notable changes to the Sending Shipping Label module for OpenCart will be documented in this file.

## [3.0] - 2025-05-17

### Added
- Initial release of Sending Shipping Label module for OpenCart 3.x
- Integration with Sending Spain API for shipment creation
- Automatic shipping label generation from OpenCart orders
- Pickup scheduling functionality
- Support for both QA (testing) and Live environments
- Configurable shipping options:
  - Saturday delivery
  - SMS notifications
  - Email notifications
  - Return shipments
  - Agree return option
- Database table for storing shipping label information
- Admin interface for module configuration
- Buttons in order detail page for:
  - Creating shipments
  - Creating pickups
- API authentication using OAuth2 client credentials
- Label storage in OpenCart storage directory
- Automatic cleanup of labels older than 15 days

### Features
- Real-time integration with Sending Spain API
- ZPL label format for shipments
- PDF label format for pickups
- Order tracking number storage
- Comprehensive error handling and validation
- Multi-language support (English included)
- Configurable sender and consignee information
- Package weight and count calculation
- Client reference tracking

### Technical Details
- PHP 7.0+ compatible
- Uses cURL for API communication
- MySQL/MariaDB database support
- OpenCart 3.x compatible
- OCMOD modification system integration

### Configuration Options
- Environment selection (Test/Live)
- Client credentials (ID and Secret)
- Client type and center
- Warehouse address configuration
- Shipping feature toggles
- Direct delivery options
- Department store settings

### API Endpoints
- OAuth token authentication
- Shipment creation
- Pickup creation
- Label retrieval (shipment and pickup)

---

## Future Roadmap

### Planned Features
- Bulk label generation from order list
- Label printing directly from admin panel
- Tracking number customer notifications
- Return label generation
- Multi-warehouse support
- Enhanced error logging
- Performance optimization for large order volumes
- Additional label formats (PDF for shipments)
- Integration with OpenCart shipping methods
- Automated pickup scheduling
- Label history and audit trail
- Export functionality for shipping data

### Improvements
- Better error messages and user feedback
- Enhanced validation for address fields
- Improved label storage management
- Better integration with OpenCart order statuses
- Support for custom fields
- Better documentation and examples
- API response caching
- Webhook support for status updates

---

## Version History

| Version | Release Date | Description |
|---------|-------------|-------------|
| 3.0     | 2025-05-17  | Initial release with core functionality |

---

## Support and Updates

For support, bug reports, or feature requests, please contact:
- Developer: siafinfoweb.com
- Website: http://www.siafinfoweb.com

## License

Copyright © 2025 siafinfoweb.com. All rights reserved.
