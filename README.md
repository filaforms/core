# FilaForms

[![Tests](https://github.com/filaforms/core/actions/workflows/tests.yml/badge.svg)](https://github.com/filaforms/core/actions/workflows/tests.yml)

## **Package Overview**

**FilaForms** is the ultimate zero-code Google Forms alternative for Laravel applications using Filament. Built on the proven Custom Fields plugin foundation, it provides enterprise-grade form building capabilities without requiring any programming knowledge.

---

## **What is FilaForms?**

FilaForms transforms any Laravel Filament application into a powerful form creation platform. Users can design, customize, and deploy professional forms through an intuitive drag-and-drop interface, collect submissions, and analyze responses - all without writing a single line of code.

### **Key Differentiators**

- **Zero Configuration**: Install once, create unlimited forms immediately
- **Custom Fields Powered**: Built on enterprise-grade Custom Fields plugin - https://custom-fields.relaticle.com/introduction
- **Google Forms Experience**: Familiar, user-friendly interface
- **Complete Solution**: Forms, submissions, analytics, and reporting in one package
- **Filament Native**: Seamlessly integrates with existing Filament admin panels

---

## **Core Features**

### **🎨 Visual Form Builder**

**Drag & Drop Interface**

- Intuitive form designer similar to Google Forms
- Real-time preview as you build
- No technical knowledge required
- Visual field arrangement and styling

**Comprehensive Field Types**

- Text inputs (single line, multi-line, rich text)
- Selection fields (dropdown, radio buttons, checkboxes)
- Data collection (date, time, number, email, phone, URL)
- File uploads with type and size restrictions
- Advanced fields (rating, signature, address, currency)
- Custom field types via Custom Fields plugin

**Smart Form Logic**

- Conditional field visibility based on user responses
- Dynamic field requirements
- Multi-step form creation
- Progress indicators and navigation
- Form branching and skip logic

### **📱 Public Form Experience**

**Responsive Design**

- Mobile-first, responsive forms
- Works perfectly on all devices
- Fast loading times
- Accessible design standards

**Professional Appearance**

- Clean, modern interface
- Customizable themes and branding
- Logo integration and color schemes
- Typography controls
- Custom CSS support for advanced styling

**User-Friendly Features**

- Real-time field validation
- Progress saving for long forms
- File drag-and-drop uploads
- Auto-complete suggestions
- Success and error messaging

### **📊 Submission Management**

**Comprehensive Dashboard**

- All form submissions in one place
- Real-time submission notifications
- Status tracking and organization
- Bulk operations and management

**Advanced Filtering & Search**

- Filter by date ranges, form types, status
- Search across all submission data
- Custom filter creation
- Saved filter presets

**Export Capabilities**

- CSV export for spreadsheet analysis
- Excel export with formatting
- PDF generation for reports
- Individual submission printing
- Scheduled automated exports

### **📈 Analytics & Reporting**

**Simple Analytics (Industry Standard)**

FilaForms includes built-in analytics that follow Google Analytics 4 and HubSpot methodologies:

- **Views**: Unique sessions that viewed the form
- **Starts**: Unique sessions that began filling the form  
- **Submissions**: Unique sessions that completed the form
- **Completion Rate**: Conversion percentage (submissions ÷ starts)
- **Time to Complete**: Average duration from start to submission

**Real Use Case Example**
```
📊 Contact Form Analytics:
👁️  Views: 100 (100 people saw the form)
▶️  Starts: 30 (30 people began filling it)  
✅  Submissions: 10 (10 people completed it)
📈  Completion Rate: 33% (10/30 conversion rate)
⏱️  Avg. Time: 2m 15s (time to complete)
```

**Key Features**
- **Resubmission Logic**: Multiple submissions from same user = 1 unique conversion
- **Funnel Progression**: Submit automatically implies start and view
- **Privacy Compliant**: Session fingerprinting without personal data
- **Real-time Display**: Analytics integrated directly in form view page

---

## **Installation & Setup**

### **Requirements**

**System Requirements**

- PHP 8.3 or higher
- Laravel 11+ application
- Filament 4.x installed
- MySQL/PostgreSQL database
- Composer package manager

**Included Dependencies**

- Custom Fields plugin (automatically installed)
- Required Filament packages
- Frontend assets and styling
- Database migrations

### **Installation Process**

**Step 1: Package Installation**
Single Composer command installs everything needed including the Custom Fields plugin dependency.

**Step 2: Automatic Setup**
Installation command automatically configures database migrations, publishes assets, sets up routing, and configures the admin panel integration.

**Step 3: Ready to Use**
Immediately access the form builder through your Filament admin panel and start creating forms.

### **Post-Installation**

**Admin Panel Access**
Forms management appears in your Filament navigation with dedicated sections for form creation, submission management, and analytics.

**Public Form URLs**
Clean, SEO-friendly URLs automatically generated for each form with optional custom domains and subdirectories.

**Email Configuration**
Optional email notification setup for form submissions, confirmations, and administrative alerts.

---

## **User Interface**

### **Admin Panel Integration**

**Navigation Structure**

- Forms: Create, edit, and manage all forms
- Submissions: View and export form responses
- Analytics: Performance metrics and reporting
- Settings: Global configuration options

**Form Builder Interface**

- Left sidebar with available field types
- Center canvas for form design
- Right panel for field configuration
- Top toolbar for form settings and actions

**Submission Management**

- Table view with filtering and sorting
- Individual submission detail views
- Bulk action capabilities
- Export and printing options

### **Public Form Interface**

**Form Display**

- Clean, professional form presentation
- Responsive layout adaptation
- Progress indicators for multi-step forms
- Real-time validation feedback

**User Experience**

- Intuitive navigation and flow
- Clear instructions and help text
- Accessibility compliance
- Fast loading and submission processing

---

## **Form Building Process**

### **Creating a New Form**

**Basic Information**

- Form title and description
- URL slug configuration
- Activation and publishing settings
- Access control options

**Field Addition**

- Drag fields from the sidebar onto the canvas
- Configure field properties and validation
- Set up conditional logic and dependencies
- Arrange fields with visual positioning

**Form Configuration**

- Customize appearance and branding
- Set up notification preferences
- Configure submission limits and expiration
- Add thank you messages and redirects

### **Field Configuration**

**Universal Field Properties**

- Labels, placeholders, and help text
- Required field designation
- Validation rules and error messages
- Conditional visibility settings

**Field-Specific Options**

- Dropdown and radio button options
- File upload restrictions and types
- Date and time format preferences
- Number ranges and validation
- Custom styling and appearance

### **Field Identification System**

**Collision-Free Architecture**

FilaForms uses a modern, industry-standard approach to field identification that eliminates naming conflicts:

- **Unique Identifiers**: Each field and section uses its ULID as the storage key
- **Immutable References**: Field codes never change, even when labels are updated
- **No Collision Detection**: Zero complexity - no suffix logic like "address_2"
- **Data Integrity**: Field renames don't break existing submission data

**Technical Implementation**

```json
{
  "custom_fields": {
    "01HZXF1A2B3C4D5E6F7G8H9J0K": "John Doe",
    "01HZXF2A2B3C4D5E6F7G8H9J0L": "john@example.com"
  }
}
```

**User Experience Benefits**

- **Form builders**: Can use identical field labels without conflicts
- **Developers**: Reliable field references that never change
- **Data exports**: Labels provide human-readable column headers
- **System reliability**: Zero risk of data overwrites or conflicts

### **Advanced Features**

**Multi-Step Forms**

- Step creation and organization
- Navigation controls and progression
- Conditional step visibility
- Progress tracking and saving

**Logic and Branching**

- Show/hide fields based on responses
- Dynamic requirement changes
- Form section toggling
- Smart field suggestions

---

## **Submission Processing**

### **Data Collection**

**Automatic Processing**

- Real-time submission validation
- Secure data storage and encryption
- Spam protection and rate limiting
- Duplicate submission handling

**File Handling**

- Secure file upload processing
- Virus scanning and validation
- Storage optimization and cleanup
- Download and access controls

### **Notification System**

**Admin Notifications**

- Instant email alerts for new submissions
- Customizable notification templates
- Multiple recipient support
- Conditional notification rules

**User Confirmations**

- Automatic confirmation emails
- Custom thank you messages
- Receipt generation and delivery
- Follow-up communication options

---

## **Analytics & Insights**

### **Performance Tracking**

**Submission Analytics**

- Real-time submission monitoring
- Completion rate calculations
- Drop-off point identification
- Time-based trend analysis

**User Behavior**

- Form interaction patterns
- Field completion rates
- Error and validation tracking
- Mobile vs desktop usage

### **Reporting Capabilities**

**Built-in Reports**

- Pre-configured report templates
- Automated report generation
- Scheduled report delivery
- Custom report creation

**Data Visualization**

- Interactive charts and graphs
- Trend line analysis
- Comparative performance views
- Export-ready visualizations

---

## **Security & Privacy**

### **Data Protection**

**Security Measures**

- CSRF protection and validation
- SQL injection prevention
- XSS attack mitigation
- Rate limiting and spam protection

**Privacy Compliance**

- GDPR compliance features
- Data retention policies
- User consent management
- Right to deletion support

### **Access Control**

**User Permissions**

- Role-based access control
- Form-specific permissions
- Submission data access limits
- Administrative privilege management

**Authentication Options**

- Public form access
- User authentication requirements
- Single sign-on integration
- Guest submission tracking

---

## **Customization Options**

### **Appearance Customization**

**Theming Options**

- Pre-built theme templates
- Custom color schemes
- Typography controls
- Layout modifications

**Branding Integration**

- Logo and image uploads
- Custom CSS injection
- Brand color matching
- Company styling consistency

### **Functionality Extensions**

**Custom Field Types**

- Integration with Custom Fields plugin ecosystem
- Third-party field type support
- Custom validation rules
- Advanced field behaviors

**Integration Capabilities**

- Webhook support for external systems
- API access for custom integrations
- Email marketing platform connections
- CRM system synchronization

---

## **Performance & Scalability**

### **Optimization Features**

**Performance Enhancements**

- Lazy loading for large forms
- Cached field configurations
- Optimized database queries
- CDN-ready asset delivery

**Scalability Support**

- High-volume submission handling
- Database optimization
- Memory-efficient processing
- Load balancing compatibility

### **Monitoring & Maintenance**

**Health Monitoring**

- System performance tracking
- Error logging and reporting
- Uptime monitoring
- Automated maintenance tasks

**Backup & Recovery**

- Automated data backups
- Form configuration exports
- Disaster recovery procedures
- Data migration tools

---

## **Support & Documentation**

### **User Resources**

**Documentation**

- Comprehensive user guides
- Video tutorials and walkthroughs
- Best practices documentation
- Troubleshooting guides

**Community Support**

- User community forums
- Knowledge base articles
- FAQ collections
- User-contributed content

### **Technical Support**

**Developer Resources**

- API documentation
- Integration guides
- Custom field development
- Extension creation tutorials

**Professional Support**

- Priority technical support
- Custom development services
- Training and consultation
- Enterprise support packages

---

## **License**

FilaForms is open source under the MIT license. See [LICENSE.md](LICENSE.md).

---

## **Development Standards**

### **Code Quality Requirements**

**Type Safety (MANDATORY)**
- **PHPStan Level 5** compliance (moving towards Level 6)
- **100% type coverage** enforced via Pest
- All methods must have explicit return types
- All parameters must have type declarations
- Array types must be documented with PHPDoc

**Quality Checks**
```bash
# Run before every commit
composer lint          # Format code with Laravel Pint
composer test:types    # Check PHPStan compliance
composer test:type-coverage  # Verify 100% type coverage
composer test          # Run full test suite
```

**Type Declaration Examples**
```php
// ✅ Correct - Fully typed with array shapes
/**
 * @param array<string, mixed> $data
 * @return array{success: bool, message: string}
 */
public function process(array $data): array
{
    // Implementation
}

// ❌ Incorrect - Missing types
public function process($data)
{
    // Never acceptable
}
```

### **Development Workflow**

1. **Before Starting Work**
   - Pull latest changes
   - Run `composer install`
   - Check PHPStan level in `phpstan.neon`

2. **During Development**
   - Use `declare(strict_types=1)` in all PHP files
   - Add PHPDoc for complex types
   - Run `composer test:types` frequently

3. **Before Committing**
   - Run `composer lint` to format code
   - Run `composer test:types` to check PHPStan
   - Run `composer test:type-coverage` to verify coverage
   - Fix ALL type errors - no exceptions

### **PHPStan Configuration**

Current configuration in `phpstan.neon`:
```yaml
parameters:
    level: 5  # Strict type checking
    paths:
        - src
```

**Common PHPStan Fixes:**
- Add `@param array<key-type, value-type>` for arrays
- Use `?Type` or `Type|null` for nullable types
- Type all closure parameters: `fn (string $x): int`
- Add property types to all class properties

---

## **Future Development**

### **Planned Features**

- Advanced workflow automation
- Enhanced integration capabilities
- Mobile app for form management
- Advanced analytics and AI insights
- Enterprise security enhancements

### **Community Contributions**

- Open source development model
- Community feature requests
- Pull request acceptance process
- Developer collaboration opportunities

---

## **Contributing**

### **Contribution Requirements**

All contributions must meet our strict type safety standards:

1. **Type Coverage**: Code must maintain 100% type coverage
2. **PHPStan Compliance**: Must pass PHPStan Level 5 analysis
3. **Testing**: All new features must include tests
4. **Documentation**: Update relevant documentation

### **Pull Request Checklist**

Before submitting a PR, ensure:

- [ ] All files use `declare(strict_types=1)`
- [ ] All methods have return type declarations
- [ ] All parameters have type hints
- [ ] Arrays are documented with PHPDoc shapes
- [ ] `composer lint` passes (code formatting)
- [ ] `composer test:types` passes (PHPStan)
- [ ] `composer test:type-coverage` shows 100%
- [ ] `composer test` passes (all tests)
- [ ] Documentation is updated if needed

### **Setting Up Development Environment**

```bash
# Clone the repository
git clone [repository-url]
cd filaforms-plugin

# Install dependencies
composer install

# Run quality checks
composer lint
composer test:types
composer test:type-coverage
composer test
```

### **Type Safety Guidelines**

```php
// Always use strict types
declare(strict_types=1);

// Document array structures
/**
 * @param array{
 *     id: int,
 *     name: string,
 *     fields: array<string, mixed>
 * } $formData
 */
public function createForm(array $formData): Form

// Type all closures
$fields->map(fn (Field $field): string => $field->getName());

// Be explicit about nullability
public function findForm(int $id): ?Form
```

---

FilaForms represents the perfect balance between simplicity and power, providing enterprise-grade form building capabilities without the complexity typically associated with such comprehensive solutions. Whether you're collecting customer feedback, conducting surveys, managing registrations, or building complex data collection workflows, FilaForms provides everything you need in one elegant, easy-to-use package.