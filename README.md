# Barangay Management System

A comprehensive web-based system for managing barangay operations, resident records, document requests, and administrative tasks.

## Features

### 🏛️ Admin/Staff Features
- **Dashboard** - Real-time statistics and overview
- **Resident Management** - Complete resident database with household records
- **Document Processing** - Digital processing of barangay clearances, certificates, and permits
- **Blotter System** - Incident reporting and case management
- **Officials Management** - Barangay officials and staff records
- **Announcements** - Community notifications and events
- **Reports** - Comprehensive reporting and analytics
- **Settings** - System configuration and user management

### 👥 Resident Features
- **Document Requests** - Online request for barangay documents
- **Request Tracking** - Monitor status of document requests
- **Announcements** - View barangay news and events
- **Profile Management** - Update personal information

## System Requirements

- **Web Server**: Apache (XAMPP recommended)
- **PHP**: Version 7.4 or higher
- **Database**: MySQL 5.7 or higher
- **Browser**: Modern web browser (Chrome, Firefox, Safari, Edge)

## Installation

### 1. Setup Database
1. Start XAMPP and ensure Apache and MySQL are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `BISN_db`
4. Import the `database.sql` file to create all tables

### 2. Configure System
1. Copy the files to your XAMPP htdocs directory (`C:\xampp\htdocs\Baranggaysystem\`)
2. Update database credentials in `config.php` if needed
3. Ensure the `uploads/` directory is writable

### 3. Access the System
- **URL**: http://localhost/Baranggaysystem/
- **Default Admin Login**:
  - Username: `admin`
  - Password: `admin123`

## Project Structure

```
Baranggaysystem/
├── admin/                  # Admin panel pages
│   ├── dashboard.php      # Admin dashboard
│   ├── residents.php      # Resident management
│   ├── documents.php      # Document processing
│   ├── blotter.php        # Blotter records
│   ├── officials.php      # Officials management
│   ├── announcements.php  # Announcements
│   ├── reports.php        # Reports
│   └── settings.php       # System settings
├── resident/              # Resident panel pages
│   ├── dashboard.php      # Resident dashboard
│   ├── request_document.php
│   ├── my_requests.php
│   ├── announcements.php
│   └── profile.php
├── includes/             # Shared components
│   ├── header.php         # Page header and navigation
│   └── footer.php         # Page footer and scripts
├── assets/               # Static assets
│   ├── css/
│   │   └── style.css     # Custom styles
│   └── js/
│       └── script.js     # Custom JavaScript
├── uploads/              # File upload directory
├── config.php            # Database and system configuration
├── login.php             # Login page
├── logout.php            # Logout handler
├── index.php             # Entry point with role redirection
├── database.sql          # Database schema
└── README.md             # This file
```

## Database Schema

### Core Tables
- **users** - System authentication and roles
- **residents** - Resident information and records
- **households** - Household management
- **officials** - Barangay officials and staff
- **document_requests** - Document processing
- **blotter_records** - Incident reports
- **announcements** - Community notifications
- **activity_logs** - System audit trail

## User Roles

### Admin
- Full system access
- User management
- System configuration
- All modules access

### Staff
- Limited administrative access
- Document processing
- Resident management
- Blotter management

### Resident
- Document requests
- View announcements
- Profile management
- Request tracking

## Security Features

- Password hashing using PHP's `password_hash()`
- Session-based authentication
- Role-based access control
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection
- Activity logging

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Development

### Technologies Used
- **Backend**: PHP 8.x
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 5.3
- **Database**: MySQL
- **Icons**: Font Awesome 6
- **Charts**: Chart.js

### Code Standards
- PSR-4 autoloading
- MVC architecture pattern
- Responsive design
- Mobile-friendly interface
- Accessibility compliance

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL service is running
   - Verify database credentials in `config.php`
   - Ensure database `barangay_system` exists

2. **File Upload Issues**
   - Check `uploads/` directory permissions
   - Verify PHP upload limits in `php.ini`
   - Ensure sufficient disk space

3. **Session Issues**
   - Check PHP session configuration
   - Verify browser cookies are enabled
   - Clear browser cache if needed

### Error Logging
- PHP errors are logged to the server error log
- Database errors are logged to PHP error log
- User activities are logged to `activity_logs` table

## Support

For technical support or questions:
1. Check the troubleshooting section
2. Review error logs
3. Verify system requirements
4. Test with default admin credentials

## License

This project is open-source and available under the MIT License.

## Contributing

When contributing to this project:
1. Follow the existing code style
2. Test all changes thoroughly
3. Update documentation as needed
4. Ensure security best practices

## Version History

### Version 1.0.0
- Initial release
- Core functionality implemented
- Admin and resident panels
- Database schema
- Authentication system
- Basic modules

---

**Note**: This system is designed for barangay-level governance in the Philippines. Features and terminology are tailored to local government operations and requirements.
