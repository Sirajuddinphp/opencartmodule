# Sending Shipping Label Module for OpenCart 3.x

This OpenCart extension integrates with the Sending Spain shipping API to generate shipping labels and manage pickups directly from your OpenCart admin panel.

## Features

- **Automatic Label Generation**: Create shipping labels directly from order details
- **Pickup Management**: Schedule pickups with the Sending Spain service
- **API Integration**: Seamless integration with Sending Spain API (QA and Live environments)
- **Order Integration**: Generate labels from individual orders or bulk operations
- **Label Storage**: Automatic storage and management of shipping labels
- **Configurable Options**: Multiple shipping options including Saturday delivery, SMS/Email notifications, and return shipments

## Requirements

- OpenCart 3.x
- PHP 7.0 or higher
- cURL PHP extension enabled
- MySQL 5.6 or higher
- Valid Sending Spain API credentials (Client ID and Client Secret)

## Installation

### Standard Installation

1. Download the `3x.ocmod.zip` file
2. Log in to your OpenCart admin panel
3. Navigate to **Extensions** → **Installer**
4. Upload the `3x.ocmod.zip` file
5. Go to **Extensions** → **Extensions** → **Modules**
6. Find "Sending Shipping Label" and click the **Install** button
7. Click **Edit** to configure the module

### Manual Installation

1. Extract the `3x.ocmod.zip` file
2. Upload the contents of the `upload` folder to your OpenCart root directory
3. Install the modification by going to **Extensions** → **Modifications** and clicking **Refresh**
4. Navigate to **Extensions** → **Extensions** → **Modules**
5. Find "Sending Shipping Label" and click **Install**

## Configuration

After installation, configure the module:

1. Navigate to **Extensions** → **Extensions** → **Modules**
2. Find "Sending Shipping Label" and click **Edit**
3. Configure the following settings:

### API Settings Tab

- **Environment**: Choose between Test (QA) or Live environment
- **Client Type**: Your Sending Spain client type
- **Client Center**: Your client center code
- **Client ID**: Your Sending Spain API Client ID
- **Client Secret**: Your Sending Spain API Client Secret

### Address Settings Tab

- **Street**: Your warehouse/pickup address
- **City**: Your city
- **ZIP Code**: Your postal code
- **Country**: Your country (default: ES for Spain)

### Shipping Options

- **Direct Delivery**: Enable direct delivery option
- **Agreed Price**: Use agreed pricing
- **Department Store**: Enable department store delivery
- **Return Shipment**: Allow return shipments
- **Agree Return**: Enable return agreement
- **Saturday Delivery**: Enable Saturday delivery
- **Send Mail**: Send email notifications to customers
- **Send SMS**: Send SMS notifications to customers

4. Click **Save**

## Usage

### Generating Shipping Labels

#### From Order Details

1. Navigate to **Sales** → **Orders**
2. Click on an order to view details
3. Click the **Sending** button to generate a shipping label
4. The label will be generated and stored in the system

#### From Order List (Bulk)

1. Navigate to **Sales** → **Orders**
2. Select multiple orders using checkboxes
3. Click the **Sending** button (if enabled)
4. Labels will be generated for all selected orders

### Creating Pickups

1. Navigate to **Sales** → **Orders**
2. Click on an order to view details
3. Click the **Sending Pickup** button
4. A pickup request will be created with the Sending Spain service

## Database

The module creates one database table:

**`oc_order_sending_label`**
- `label_id` (INT, Primary Key, Auto Increment)
- `order_id` (INT) - OpenCart order ID
- `send_id` (VARCHAR 255) - Sending Spain shipment ID
- `trackingNumber` (VARCHAR 255) - Tracking number
- `label_data` (TEXT) - Full API response data
- `label_path` (TEXT) - Path to stored label file
- `date_generated` (DATETIME) - Label generation timestamp

## API Endpoints

The module uses the following Sending Spain API endpoints:

- **Authentication**: `/user-access/api/manager/oauth/token`
- **Create Shipment**: `/interfaces-sending/api/manager/shipments`
- **Create Pickup**: `/interfaces-sending/api/manager/pickups`
- **Get Label**: `/interfaces-sending/api/manager/shipments/{id}/label`
- **Get Pickup Label**: `/interfaces-sending/api/manager/pickups/{id}/label`

## File Structure

```
upload/
├── admin/
│   ├── controller/
│   │   └── extension/
│   │       └── module/
│   │           └── sending_shipping.php
│   ├── language/
│   │   └── en-gb/
│   │       └── extension/
│   │           └── module/
│   │               └── sending_shipping.php
│   └── view/
│       └── template/
│           └── extension/
│               └── module/
│                   └── sending_shipping.twig
└── system/
    └── library/
        └── sendingshipping.php
```

## Troubleshooting

### API Authentication Fails

- Verify your Client ID and Client Secret are correct
- Check that you're using the correct environment (Test/Live)
- Ensure cURL is enabled in PHP

### Labels Not Generating

- Check system logs in OpenCart admin
- Verify all required order fields are populated (shipping address, weight, etc.)
- Ensure database table was created during installation

### Buttons Not Showing

- Clear OpenCart cache (System → Settings → click Refresh buttons)
- Verify the module is installed and enabled
- Check that modifications are refreshed

## Support

For API documentation and support, visit:
- [Sending Spain](https://www.sending.es)
- API Base URL (Live): https://sending.alerce.cloud
- API Base URL (QA): https://sending-qa.alerce.cloud

## Developer

Developed by siafinfoweb.com
- Website: http://www.siafinfoweb.com

## Version

Current Version: 3.0

## License

This extension is provided as-is. Please contact the developer for licensing information.
