# Payroll System Frontend

A modern, responsive front-end for the Laravel Payroll System built with Tailwind CSS and vanilla JavaScript.

## Features

### 🏠 Dashboard
- **Overview Statistics**: Total employees, monthly payroll, pending/failed HMRC submissions
- **Recent Activity**: Timeline of recent payroll processing
- **Real-time Updates**: Automatic data refresh

### 👥 Employee Management
- **Employee List**: Searchable and filterable employee directory
- **Add New Employee**: Complete employee registration form
- **Employee Details**: View and edit employee information
- **Status Management**: Active/inactive employee tracking

### 💰 Payroll Processing
- **Individual Calculation**: Calculate payroll for specific employees
- **Bulk Processing**: Process payroll for all active employees
- **Period Filtering**: Filter payrolls by pay period
- **Payslip Generation**: Download PDF payslips

### 🏛️ HMRC Integration
- **Submission Status**: Track FPS and EPS submissions
- **Connection Status**: Monitor HMRC API connection
- **Retry Failed**: Resubmit failed submissions
- **Submission History**: View all HMRC submissions

## Technology Stack

- **Frontend Framework**: Vanilla JavaScript (ES6+)
- **CSS Framework**: Tailwind CSS 4.0
- **Build Tool**: Vite
- **HTTP Client**: Fetch API
- **Icons**: Heroicons (SVG)

## File Structure

```
resources/
├── views/
│   └── app.blade.php          # Main SPA layout
├── js/
│   ├── app.js                 # Main application logic
│   └── bootstrap.js           # Bootstrap configuration
└── css/
    └── app.css                # Tailwind CSS and custom styles
```

## Key Components

### Navigation
- Single-page application with section-based navigation
- Active state management
- Responsive design for mobile devices

### Data Tables
- Sortable and searchable tables
- Responsive design with horizontal scrolling
- Action buttons for each row
- Loading states and empty states

### Modals
- Form modals for adding/editing data
- Confirmation dialogs
- Keyboard navigation (ESC to close)
- Click outside to close

### Toast Notifications
- Success, error, warning, and info messages
- Auto-dismiss after 5 seconds
- Manual dismiss option
- Slide-in animation

## API Integration

The frontend communicates with the Laravel backend through RESTful API endpoints:

### Employee Endpoints
- `GET /api/employees` - List all employees
- `POST /api/employees` - Create new employee
- `PUT /api/employees/{id}` - Update employee
- `DELETE /api/employees/{id}` - Delete employee

### Payroll Endpoints
- `GET /api/payrolls` - List all payrolls
- `POST /api/payrolls/calculate` - Calculate individual payroll
- `POST /api/payrolls/bulk-calculate` - Bulk payroll calculation
- `GET /api/payrolls/{id}/payslip` - Generate payslip PDF

### HMRC Endpoints
- `GET /api/hmrc/submissions` - List HMRC submissions
- `POST /api/hmrc/submit-fps` - Submit FPS to HMRC
- `POST /api/hmrc/submit-eps` - Submit EPS to HMRC

### Dashboard Endpoints
- `GET /api/dashboard/stats` - Dashboard statistics
- `GET /api/dashboard/payroll-summary` - Payroll summary
- `GET /api/dashboard/employee-stats` - Employee statistics
- `GET /api/dashboard/hmrc-stats` - HMRC statistics

## Setup Instructions

1. **Install Dependencies**
   ```bash
   npm install
   ```

2. **Build Assets**
   ```bash
   npm run build
   ```

3. **Development Mode**
   ```bash
   npm run dev
   ```

4. **Access Application**
   - Navigate to your Laravel application URL
   - The SPA will load automatically

## Features in Detail

### Dashboard
- **Real-time Statistics**: Employee count, monthly payroll totals
- **Activity Feed**: Recent payroll processing activities
- **Status Indicators**: HMRC submission status overview
- **Quick Actions**: Direct links to common tasks

### Employee Management
- **Search Functionality**: Real-time search across all employee fields
- **Filtering Options**: Filter by active/inactive status
- **Bulk Actions**: Future support for bulk operations
- **Validation**: Client-side form validation

### Payroll Processing
- **Calculation Engine**: Integration with backend payroll service
- **Period Management**: Monthly payroll period selection
- **Status Tracking**: Visual indicators for processed/pending payrolls
- **PDF Generation**: Direct payslip download

### HMRC Integration
- **Authentication Status**: Visual connection status indicator
- **Submission Tracking**: Complete audit trail of submissions
- **Error Handling**: Detailed error messages and retry options
- **Compliance**: Built for UK HMRC requirements

## Responsive Design

The application is fully responsive and works on:
- **Desktop**: Full feature set with optimal layout
- **Tablet**: Adapted layout with touch-friendly controls
- **Mobile**: Simplified navigation with essential features

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Security Features

- **CSRF Protection**: All API requests include CSRF tokens
- **Input Validation**: Client-side validation with server-side verification
- **Secure Headers**: Proper security headers for API requests
- **Error Handling**: Graceful error handling without exposing sensitive data

## Performance Optimizations

- **Lazy Loading**: Data loaded on demand
- **Debounced Search**: Optimized search with 300ms debounce
- **Efficient DOM Updates**: Minimal DOM manipulation
- **Asset Optimization**: Vite-optimized CSS and JS bundles

## Future Enhancements

- **Real-time Updates**: WebSocket integration for live updates
- **Advanced Filtering**: More sophisticated filtering options
- **Bulk Operations**: Bulk employee and payroll operations
- **Reporting**: Advanced reporting and analytics
- **Mobile App**: Progressive Web App (PWA) features

## Troubleshooting

### Common Issues

1. **Assets Not Loading**
   - Run `npm run build` to compile assets
   - Check Vite configuration

2. **API Errors**
   - Verify Laravel routes are working
   - Check CSRF token configuration

3. **Styling Issues**
   - Ensure Tailwind CSS is properly configured
   - Check for CSS conflicts

### Debug Mode

Enable debug mode by adding to browser console:
```javascript
localStorage.setItem('payroll_debug', 'true');
```

This will enable additional console logging for troubleshooting.

## Contributing

1. Follow the existing code style
2. Add comments for complex functionality
3. Test on multiple browsers
4. Update documentation for new features

## License

This frontend is part of the Laravel Payroll System and follows the same license terms. 