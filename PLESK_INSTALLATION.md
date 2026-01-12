# Plesk Installation Guide for Sending Shipping Label Module

This guide provides detailed instructions for installing and configuring the Sending Shipping Label module on OpenCart installations hosted on Plesk.

## Prerequisites

Before installing this module on Plesk, ensure you have:

1. OpenCart 3.x installed and running on your Plesk server
2. Access to Plesk Control Panel with sufficient privileges
3. FTP/SFTP access or File Manager access in Plesk
4. Database access through phpMyAdmin or Plesk database management
5. Valid Sending Spain API credentials

## PHP Configuration Requirements

### Checking PHP Settings in Plesk

1. Log in to your Plesk Control Panel
2. Go to **Domains** → Select your domain
3. Click **PHP Settings**
4. Verify the following extensions are enabled:
   - `curl` - Required for API communication
   - `json` - Required for API data handling
   - `mysqli` or `pdo_mysql` - Required for database operations
   - `openssl` - Required for secure API connections

### Recommended PHP Settings

Configure these settings in Plesk PHP Settings:

```
memory_limit = 256M (minimum 128M)
max_execution_time = 300
max_input_time = 300
post_max_size = 64M
upload_max_filesize = 64M
```

## Installation Methods

### Method 1: Using OpenCart Extension Installer (Recommended)

1. **Access OpenCart Admin**
   - Navigate to your OpenCart admin panel (usually `https://yourdomain.com/admin`)
   - Log in with your admin credentials

2. **Upload Extension**
   - Go to **Extensions** → **Installer**
   - Click **Upload** button
   - Select the `3x.ocmod.zip` file
   - Wait for upload to complete

3. **Install Module**
   - Navigate to **Extensions** → **Extensions**
   - Select **Modules** from the extension type dropdown
   - Find "Sending Shipping Label" in the list
   - Click **Install** button (green plus icon)

4. **Configure Module**
   - After installation, click **Edit** button (blue pencil icon)
   - Configure your API credentials and settings
   - Click **Save**

### Method 2: Manual Installation via Plesk File Manager

1. **Access Plesk File Manager**
   - Log in to Plesk Control Panel
   - Go to **Files** → **File Manager**
   - Navigate to your OpenCart root directory (usually `httpdocs` or `public_html`)

2. **Extract and Upload Files**
   - Extract the `3x.ocmod.zip` file on your local computer
   - Upload the contents of the `upload` folder to your OpenCart root directory
   - Ensure the directory structure is preserved:
     ```
     httpdocs/
     ├── admin/
     │   ├── controller/extension/module/sending_shipping.php
     │   ├── language/en-gb/extension/module/sending_shipping.php
     │   └── view/template/extension/module/sending_shipping.twig
     └── system/
         └── library/sendingshipping.php
     ```

3. **Set File Permissions**
   - Select the uploaded files in File Manager
   - Click **Change Permissions**
   - Set permissions to `644` for files and `755` for directories
   - Ensure the web server user can read these files

4. **Install via Database**
   - Go to **Databases** → **phpMyAdmin** in Plesk
   - Select your OpenCart database
   - Create the required table by running this SQL:
   
   ```sql
   CREATE TABLE IF NOT EXISTS `oc_order_sending_label` (
       `label_id` INT AUTO_INCREMENT,
       `order_id` INT NOT NULL,
       `send_id` VARCHAR(255) NULL,
       `trackingNumber` VARCHAR(255) NULL,
       `label_data` TEXT NOT NULL,
       `label_path` TEXT NOT NULL,
       `date_generated` DATETIME NOT NULL,
       PRIMARY KEY (`label_id`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
   ```
   
   **Note**: If your OpenCart uses a different table prefix (not `oc_`), replace `oc_` with your prefix.

5. **Refresh Modifications**
   - Log in to OpenCart admin panel
   - Go to **Extensions** → **Modifications**
   - Click the blue **Refresh** button to clear the modification cache

6. **Enable Module**
   - Navigate to **Extensions** → **Extensions** → **Modules**
   - Find "Sending Shipping Label"
   - Click **Install** button

### Method 3: FTP/SFTP Installation

1. **Access via FTP/SFTP**
   - Use an FTP client (FileZilla, WinSCP, etc.)
   - Connect using credentials from Plesk:
     - Host: Your server IP or domain
     - Username: Your Plesk FTP username
     - Password: Your Plesk FTP password
     - Port: 21 (FTP) or 22 (SFTP)

2. **Upload Files**
   - Extract `3x.ocmod.zip` locally
   - Navigate to OpenCart root directory on server
   - Upload contents of `upload` folder maintaining directory structure
   - Set file permissions via FTP client (644 for files, 755 for folders)

3. **Complete Installation**
   - Follow steps 4-6 from Method 2 above

## File Permissions Configuration

### Setting Correct Permissions via Plesk

1. Go to **Files** → **File Manager**
2. Navigate to your OpenCart directory
3. Set these permissions:

```
Files (644):
- upload/admin/controller/extension/module/sending_shipping.php
- upload/admin/language/en-gb/extension/module/sending_shipping.php
- upload/admin/view/template/extension/module/sending_shipping.twig
- upload/system/library/sendingshipping.php

Directories (755):
- upload/admin/
- upload/admin/controller/
- upload/admin/controller/extension/
- upload/admin/controller/extension/module/
- upload/system/
- upload/system/library/
```

### Label Storage Directory

The module stores generated labels in OpenCart's storage directory. Ensure this directory is writable:

```
chmod 755 storage/
chmod 755 storage/upload/
```

In Plesk File Manager:
1. Navigate to the `storage` directory
2. Right-click → **Change Permissions**
3. Enable write permissions for owner and group

## Plesk-Specific Configuration

### SSL/TLS Configuration

The module requires HTTPS for API communication. Ensure SSL is properly configured:

1. **Enable SSL in Plesk**
   - Go to **Websites & Domains**
   - Click **SSL/TLS Certificates**
   - Install a Let's Encrypt certificate (free) or upload your own
   - Enable "Permanent SEO-safe 301 redirect from HTTP to HTTPS"

2. **Verify OpenSSL**
   - The module uses cURL with OpenSSL for secure API calls
   - This is typically enabled by default in Plesk

### Firewall Configuration

Ensure outbound connections to Sending Spain API servers are allowed:

**API Endpoints to Whitelist:**
- `sending.alerce.cloud` (Production)
- `sending-qa.alerce.cloud` (Testing/QA)

**Ports:**
- Port 443 (HTTPS) - must be open for outbound connections

To configure in Plesk:
1. Go to **Tools & Settings** → **Firewall**
2. Ensure outbound HTTPS (port 443) is allowed
3. Add specific rules if you have restrictive firewall policies

### Cron Job for Label Cleanup (Optional)

The module includes functionality to clean up old labels. Set up a cron job in Plesk:

1. Go to **Websites & Domains** → **Scheduled Tasks (Cron Jobs)**
2. Click **Add Task**
3. Configure:
   - **Task type**: Run a command
   - **Command**: `curl -s https://yourdomain.com/index.php?route=common/home/unsetpdf`
   - **Schedule**: Daily at 2:00 AM
   - **Description**: Cleanup old shipping labels (15+ days)

Or use PHP CLI:
```bash
/opt/plesk/php/7.4/bin/php /var/www/vhosts/yourdomain.com/httpdocs/index.php route=common/home/unsetpdf
```

## Database Configuration

### Verifying Database Connection

1. In Plesk, go to **Databases** → **phpMyAdmin**
2. Select your OpenCart database
3. Verify the `oc_order_sending_label` table exists
4. Check table structure matches requirements

### Database User Permissions

Ensure your OpenCart database user has these privileges:
- SELECT
- INSERT
- UPDATE
- DELETE
- CREATE (for initial table creation)

To check/modify in Plesk:
1. Go to **Databases**
2. Click on your database
3. Click **User Management**
4. Ensure the OpenCart user has appropriate permissions

## Troubleshooting Plesk-Specific Issues

### Issue: Module files not accessible (404 errors)

**Solution:**
1. Check file permissions (644 for files, 755 for directories)
2. Verify files are in correct directories
3. Check that PHP is processing files correctly:
   - Go to **PHP Settings** in Plesk
   - Ensure "Application handler" is set to proper PHP version

### Issue: API calls failing

**Solution:**
1. Verify cURL is enabled:
   ```bash
   php -m | grep curl
   ```
2. Check PHP error log in Plesk:
   - **Websites & Domains** → **Logs** → **Error Log**
3. Verify outbound HTTPS connections are allowed
4. Test API connectivity:
   ```bash
   curl -I https://sending.alerce.cloud
   ```

### Issue: Database table not created

**Solution:**
1. Check database user permissions in Plesk
2. Manually create table using phpMyAdmin (see SQL above)
3. Verify correct table prefix in OpenCart config files

### Issue: Write permissions errors

**Solution:**
1. Check and set proper permissions on storage directory
2. Verify PHP user ownership:
   ```bash
   chown -R apache:apache storage/
   # or for nginx:
   chown -R nginx:nginx storage/
   ```
3. In Plesk, check **PHP Settings** → **php_admin_value open_basedir**

### Issue: Memory limit exceeded

**Solution:**
1. Increase PHP memory limit in Plesk:
   - **PHP Settings** → **memory_limit** → Set to `256M`
2. Or add to `.htaccess` in OpenCart root:
   ```apache
   php_value memory_limit 256M
   ```

### Issue: Modification not applying

**Solution:**
1. Clear OpenCart caches:
   - Admin → **Dashboard** → Clear all cache buttons
   - **Extensions** → **Modifications** → Click **Refresh**
2. Clear Plesk/server cache if using OPcache:
   - Restart PHP-FPM in Plesk
   - Or reload web server

## Performance Optimization in Plesk

### PHP-FPM Configuration

For better performance with this module:

1. **Enable PHP-FPM**
   - **Websites & Domains** → **PHP Settings**
   - Select PHP-FPM application handler

2. **Optimize PHP-FPM settings**
   - Go to **Tools & Settings** → **PHP Settings**
   - Adjust `pm.max_children` and `pm.max_requests` based on server resources

### Database Optimization

1. Add index for better query performance:
   ```sql
   ALTER TABLE `oc_order_sending_label` 
   ADD INDEX `idx_order_id` (`order_id`),
   ADD INDEX `idx_date_generated` (`date_generated`);
   ```

2. Regular database maintenance:
   - Use phpMyAdmin → **Operations** → **Optimize table**

## Security Best Practices

### Securing API Credentials

1. **Use strong passwords** for API Client Secret
2. **Restrict admin access** in Plesk
3. **Enable two-factor authentication** in Plesk
4. **Regular backups** using Plesk Backup Manager

### File Security

1. Restrict access to sensitive files via `.htaccess`:
   ```apache
   <Files "sendingshipping.php">
       Order Deny,Allow
       Deny from all
   </Files>
   ```

2. Keep OpenCart and all extensions updated
3. Use Plesk Security Advisor recommendations

## Backup and Restore

### Before Installing

Create a backup in Plesk:
1. **Websites & Domains** → **Backup Manager**
2. Click **Back Up**
3. Select full backup including files and database

### After Configuration

Export module settings:
1. Use phpMyAdmin to export `oc_setting` table rows where `key` LIKE '%sending_shipping%'
2. Store API credentials securely offline

## Testing the Installation

1. **Test API Connection**
   - Configure module with test/QA credentials
   - Create a test order in OpenCart
   - Try generating a shipping label
   - Check OpenCart error logs: `system/storage/logs/error.txt`

2. **Verify in Plesk Logs**
   - Check **Websites & Domains** → **Logs** → **Access Log**
   - Look for API calls to `sending.alerce.cloud` or `sending-qa.alerce.cloud`

3. **Monitor Performance**
   - Use Plesk **Statistics** to monitor resource usage
   - Check if module affects page load times

## Support Resources

### Plesk Resources
- [Plesk Documentation](https://docs.plesk.com/)
- [Plesk Support](https://support.plesk.com/)

### OpenCart Resources
- [OpenCart Documentation](https://docs.opencart.com/)
- [OpenCart Forums](https://forum.opencart.com/)

### Module Support
- Developer: siafinfoweb.com
- Website: http://www.siafinfoweb.com

## Maintenance Checklist

- [ ] Verify API credentials are current
- [ ] Check storage directory space for labels
- [ ] Monitor error logs regularly
- [ ] Keep OpenCart updated
- [ ] Update Plesk and PHP versions as needed
- [ ] Test module after major updates
- [ ] Backup configuration before changes
- [ ] Review and clean old shipping labels

## Version Information

- Module Version: 3.0
- Compatible with: OpenCart 3.x
- Tested on: Plesk Obsidian 18.0.40+
- PHP Versions: 7.0 - 8.1
- MySQL/MariaDB: 5.6+

## Additional Notes

- Always test in a staging environment first
- Keep a backup of your working configuration
- Document any custom modifications
- Follow Plesk security best practices
- Monitor API usage and costs

---

For technical support or questions specific to Plesk hosting, consult with your hosting provider or Plesk administrator.
