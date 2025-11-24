# SplashMarketing

A complete multi-tenant Email & SMS Marketing SaaS platform built with pure PHP and MySQL.

## Features

- **Multi-Tenant Architecture**: Isolated data for each tenant with subscription-based access
- **Contact Management**: Import/export contacts, custom fields, list management
- **Dynamic Segments**: Filter contacts dynamically using JSON-based conditions
- **Email & SMS Templates**: Create reusable templates with variable placeholders
- **Campaign Management**: Create, schedule, and send email/SMS campaigns
- **Tracking & Analytics**: Open tracking, click tracking, unsubscribe handling
- **Advanced Reports**: Contacts, campaigns, monthly summaries - all exportable to CSV
- **Subscription Management**: Multiple plans with quota enforcement
- **REST API**: Full API access for integration
- **Activity Logging**: Complete audit trail
- **Role-Based Access**: Platform admin, tenant admin, marketer, viewer roles

## Requirements

- PHP 7.0 or higher (supports up to PHP 8.x)
- MySQL 5.7+ or MariaDB 10.2+
- Apache or Nginx web server
- PHP Extensions:
  - pdo_mysql
  - mbstring
  - openssl
  - json
  - fileinfo
  - gd (for tracking pixel)

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/ahmedsaadawi13/SplashMarketing.git
cd SplashMarketing
```

### 2. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` and configure your database credentials:

```
DB_HOST=localhost
DB_NAME=splashmarketing
DB_USER=root
DB_PASS=your_password
APP_URL=http://localhost
```

### 3. Import Database

```bash
mysql -u root -p < database.sql
```

This will create:
- Database schema
- Default subscription plans (Starter, Professional, Enterprise)
- Platform admin user (email: admin@splashmarketing.com, password: admin123)

### 4. Set File Permissions

```bash
chmod -R 755 storage/
chmod -R 755 public/assets/
```

### 5. Configure Web Server

#### Apache

Create virtual host configuration:

```apache
<VirtualHost *:80>
    ServerName splashmarketing.local
    DocumentRoot /path/to/SplashMarketing/public

    <Directory /path/to/SplashMarketing/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashmarketing_error.log
    CustomLog ${APACHE_LOG_DIR}/splashmarketing_access.log combined
</VirtualHost>
```

Create `.htaccess` in `/public`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx

```nginx
server {
    listen 80;
    server_name splashmarketing.local;
    root /path/to/SplashMarketing/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

### 6. Configure Cron Job (Optional)

For scheduled campaigns, add this to your crontab:

```bash
* * * * * php /path/to/SplashMarketing/cron/send_scheduled_campaigns.php >> /path/to/SplashMarketing/storage/logs/cron.log 2>&1
```

## Usage

### First Login

1. Navigate to `http://your-domain/login`
2. Platform Admin Login:
   - Email: `admin@splashmarketing.com`
   - Password: `admin123`

### Register New Tenant

1. Go to `/register`
2. Fill in company and user details
3. Select a subscription plan
4. After registration, login with your credentials

### Creating Contacts

1. **Manual**: Navigate to Contacts → Add Contact
2. **Import CSV**: Contacts → Import CSV
   - Required column: `email`
   - Optional: `first_name`, `last_name`, `phone`
   - Additional columns stored as custom metadata

### Managing Lists

1. Create lists: Lists → Create List
2. Add contacts to lists manually or during import
3. Lists can be used as campaign recipients

### Creating Segments

Segments allow dynamic filtering of contacts. Example filter JSON:

```json
{
  "conditions": [
    {
      "field": "email",
      "operator": "contains",
      "value": "@gmail.com"
    },
    {
      "field": "status",
      "operator": "=",
      "value": "active"
    },
    {
      "field": "metadata_json.country",
      "operator": "=",
      "value": "Saudi Arabia"
    }
  ]
}
```

Supported operators: `=`, `!=`, `contains`, `not_contains`, `starts_with`, `ends_with`, `is_empty`, `is_not_empty`

### Creating Templates

1. Navigate to Templates → Create Template
2. Select type (Email or SMS)
3. Use placeholders:
   - `{{first_name}}`
   - `{{last_name}}`
   - `{{email}}`
   - `{{phone}}`
   - Custom fields: `{{custom_field_name}}`

### Creating Campaigns

1. Campaigns → Create Campaign
2. Select template, list or segment
3. Options:
   - Send immediately
   - Schedule for later
   - Save as draft

### Tracking

Email campaigns automatically include:
- **Open tracking**: 1x1 pixel
- **Click tracking**: All links wrapped with tracking redirect
- **Unsubscribe**: Unsubscribe link in emails

## API Documentation

### Authentication

All API requests require an API key in the header:

```
X-API-KEY: your_api_key_here
```

Generate API keys from your account settings (available with Professional/Enterprise plans).

### Endpoints

#### 1. Create Contact

```http
POST /api/contacts/create
Content-Type: application/json

{
  "email": "john@example.com",
  "first_name": "John",
  "last_name": "Doe",
  "phone": "+1234567890",
  "list_id": 3,
  "metadata": {
    "country": "UAE",
    "city": "Dubai"
  }
}
```

Response:
```json
{
  "status": "success",
  "contact_id": 123
}
```

#### 2. Add Contact to List

```http
POST /api/lists/add_contact
Content-Type: application/json

{
  "contact_id": 123,
  "list_id": 3
}
```

#### 3. Create Campaign

```http
POST /api/campaigns/create
Content-Type: application/json

{
  "name": "Promo Campaign",
  "type": "email",
  "subject": "Special Offer for {{first_name}}",
  "template_id": 10,
  "list_id": 3
}
```

Response:
```json
{
  "status": "success",
  "campaign_id": 20,
  "total_recipients": 150
}
```

#### 4. Send Campaign

```http
POST /api/campaigns/send
Content-Type: application/json

{
  "campaign_id": 20
}
```

#### 5. Unsubscribe Contact

```http
POST /api/contacts/unsubscribe
Content-Type: application/json

{
  "contact_id": 123
}
```

### API Error Responses

```json
{
  "error": "Error message here"
}
```

Status codes: 200 (Success), 400 (Bad Request), 401 (Unauthorized), 403 (Forbidden), 404 (Not Found), 405 (Method Not Allowed)

## Subscription Plans

### Starter Plan - $29/month
- 1,000 contacts
- 5 lists
- 10,000 sends/month
- 3 users
- 1GB storage

### Professional Plan - $79/month
- 10,000 contacts
- 20 lists
- 100,000 sends/month
- 10 users
- 5GB storage
- API access
- Advanced reports
- A/B testing

### Enterprise Plan - $199/month
- 100,000 contacts
- 100 lists
- 1,000,000 sends/month
- 50 users
- 20GB storage
- API access
- Advanced reports
- A/B testing
- SMS sending

## User Roles

- **Platform Admin**: Manage all tenants, subscriptions, and plans
- **Tenant Admin**: Full access to tenant features
- **Marketer**: Create/manage campaigns, contacts, lists
- **Viewer**: Read-only access to reports and data

## Security Features

- Password hashing with bcrypt
- CSRF token protection on all forms
- SQL injection protection (prepared statements)
- Tenant isolation (all queries filtered by tenant_id)
- XSS protection (output escaping)
- Rate limiting on tracking endpoints
- File upload validation (MIME type, size, extension)

## File Structure

```
/app
  /controllers     - Application controllers
  /core           - MVC framework core
  /helpers        - Helper classes
  /models         - Database models
  /views          - View templates
/config           - Configuration files
/cron             - Cron job scripts
/public           - Public web root
  /assets
    /css          - Stylesheets
    /js           - JavaScript files
  index.php       - Application entry point
/storage
  /logs           - Email/SMS logs, cron logs
  /uploads        - Uploaded files
/database.sql     - Database schema
```

## Testing Checklist

- [ ] User registration and login
- [ ] Tenant isolation (users can only see their own data)
- [ ] Contact CRUD operations
- [ ] CSV import/export
- [ ] List management
- [ ] Segment filtering
- [ ] Template creation with placeholders
- [ ] Campaign creation and sending
- [ ] Email open tracking
- [ ] Link click tracking
- [ ] Unsubscribe handling
- [ ] Subscription quota enforcement
- [ ] API authentication
- [ ] API endpoints (create contact, campaign, send)
- [ ] Scheduled campaigns (cron job)
- [ ] Report generation and export

## Scalability Recommendations

1. **Database Indexing**: Add indexes on frequently queried columns
   ```sql
   CREATE INDEX idx_contacts_tenant_email ON contacts(tenant_id, email);
   CREATE INDEX idx_campaign_recipients_status ON campaign_recipients(campaign_id, status);
   ```

2. **Caching**: Implement Redis/Memcached for session storage and frequently accessed data

3. **Queue System**: Use a queue (RabbitMQ, Redis Queue) for campaign sending

4. **CDN**: Serve static assets via CDN

5. **Database Replication**: Master-slave replication for read scalability

6. **Horizontal Scaling**: Load balance across multiple application servers

## License

Proprietary - All Rights Reserved

## Support

For support, email support@splashmarketing.com

## Changelog

### Version 1.0.0 (Initial Release)
- Multi-tenant architecture
- Contact and list management
- Dynamic segmentation
- Email & SMS campaigns
- Tracking and analytics
- REST API
- Subscription management
- Activity logging
