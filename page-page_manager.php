<?php
/**
 * Template Name: Page Manager
 * 
 * This page allows administrators to manage which pages are available to members
 * and control access permissions for different user roles.
 */

// Check if user is administrator
if (!current_user_can('manage_options')) {
    wp_die('Access denied. Administrators only.');
}

get_header();

// Handle form submissions
if (isset($_POST['submit']) && wp_verify_nonce($_POST['page_manager_nonce'], 'page_manager_action')) {
    update_page_manager_settings();
}



// Get current settings
$page_manager_settings = get_option('page_manager_settings', array());
$default_settings = array(
    'enabled' => 1,
    'restricted_pages' => array(),
    'roles' => array('contributor', 'administrator')  // Only members and admin can access
);

$settings = wp_parse_args($page_manager_settings, $default_settings);

// Get all pages
$pages = get_pages(array(
    'sort_column' => 'menu_order',
    'sort_order' => 'ASC'
));

// Define the roles we use
$roles = array(
    'administrator' => 'Administrator',
    'contributor' => 'Contributor',
    'subscriber' => 'Subscriber'
);

function update_page_manager_settings() {
    global $settings;
    
    // Get and validate form data
    $restricted_pages = isset($_POST['restricted_pages']) ? array_map('intval', $_POST['restricted_pages']) : array();
    
    // Remove any invalid page IDs (0 or negative)
    $restricted_pages = array_filter($restricted_pages, function($id) {
        return $id > 0;
    });
    
    // Create new settings array - always enabled
    $new_settings = array(
        'enabled' => 1, // Always enabled
        'restricted_pages' => $restricted_pages,
        'roles' => array('contributor', 'administrator') // Fixed roles
    );
    
    // Save to database
    $update_result = update_option('page_manager_settings', $new_settings);
    
    if ($update_result) {
        // Update global settings variable
        $settings = $new_settings;
        
        // Optional: Add success log
        error_log('Page Manager settings updated successfully. Restricted pages: ' . implode(', ', $restricted_pages));
    } else {
        // Optional: Add error log
        error_log('Failed to update Page Manager settings');
    }
}
?>

<div class="page-manager-container">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Page Manager</h1>
            <p>Manage which pages are available to members and control access permissions</p>
        </div>

        <!-- Success Message -->
        <?php if (isset($_POST['submit']) && wp_verify_nonce($_POST['page_manager_nonce'], 'page_manager_action')): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                Settings saved successfully!
            </div>            
        <?php endif; ?>

        <!-- Main Form -->
        <form method="post" action="" id="page-manager-form" class="page-manager-form">
            <?php wp_nonce_field('page_manager_action', 'page_manager_nonce'); ?>
            
            <div class="form-sections">         

                <!-- Page Management Section -->
                <div class="form-section">
                    <div class="section-header">
                        <h2>Page Management</h2>
                    </div>
                    <div class="section-content">
                        <!-- Search and Filter -->
                        <div class="page-controls">
                            <div class="search-box">
                                <input type="text" id="page-search" placeholder="Search pages..." class="search-input">
                                <i class="fas fa-search search-icon"></i>
                            </div>                            
                        </div>

                        <!-- Page Lists -->
                        <div class="page-lists-container">
                            <div class="page-list-section">
                                <h3>Select Pages for Member Access</h3>
                                <p class="section-description">Select which pages will be restricted to members (Contributors) only. Administrators can access all pages.</p>
                                <div class="page-list">
                                    <?php foreach ($pages as $page): ?>
                                        <label class="page-item">
                                            <input type="checkbox" name="restricted_pages[]" value="<?php echo $page->ID; ?>" 
                                                   <?php checked(in_array($page->ID, $settings['restricted_pages'])); ?> />
                                            <span class="page-title"><?php echo esc_html($page->post_title); ?></span>
                                            <span class="page-slug"><?php echo esc_html($page->post_name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="page-count">0 of <?php echo count($pages); ?> pages selected</div>
                    </div>
                </div>

            <!-- Submit Button -->
            <div class="form-actions">
                <button type="submit" name="submit" class="submit-button">
                    <i class="fas fa-save"></i>
                    Save Settings
                </button>
                <button type="button" id="reset-settings" class="reset-button">
                    <i class="fas fa-undo"></i>
                    Reset to Defaults
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Custom CSS for this page -->
<style>
.page-manager-container {
    background: #f8f9fa;
    min-height: 100vh;
    padding: 40px 0;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h1 {
    color: #2c3e50;
    font-size: 2.5rem;
    margin-bottom: 10px;
}

.page-header p {
    color: #7f8c8d;
    font-size: 1.1rem;
}

.success-message {
    background: #d4edda;
    color: #155724;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 500;
}

.form-sections {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.form-section {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
}

.section-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px 25px;
}

.section-header h2 {
    margin: 0;
    font-size: 1.3rem;
}

.section-content {
    padding: 25px;
}

.section-description {
    color: #666;
    margin-bottom: 20px;
    font-style: italic;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.form-select, .form-textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.form-select:focus, .form-textarea:focus {
    outline: none;
    border-color: #667eea;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    padding: 10px 0;
}

.checkbox-label input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid #ddd;
    border-radius: 4px;
    position: relative;
    transition: all 0.3s ease;
}

.checkbox-label input[type="checkbox"]:checked + .checkmark {
    background: #667eea;
    border-color: #667eea;
}

.checkbox-label input[type="checkbox"]:checked + .checkmark::after {
    content: '✓';
    color: white;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 14px;
    font-weight: bold;
}

.label-text {
    font-weight: 500;
    color: #333;
}

.description {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
    margin-left: 32px;
}

.role-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.role-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.role-item:hover {
    background: #e9ecef;
}

.role-item input[type="checkbox"] {
    transform: scale(1.2);
}

.role-name {
    font-weight: 500;
    color: #333;
}

.role-count, .page-count {
    text-align: center;
    color: #666;
    font-style: italic;
    margin-top: 10px;
}

.page-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 15px;
}

.search-box {
    position: relative;
    flex: 1;
    max-width: 300px;
}

.search-input {
    width: 100%;
    padding: 12px 40px 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
}

.search-icon {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

.bulk-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.bulk-select {
    padding: 10px;
    border: 2px solid #e1e8ed;
    border-radius: 6px;
    min-width: 150px;
}

.page-list {
    max-height: 400px;
    overflow-y: auto;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    padding: 15px;
    background: #f8f9fa;
}

.page-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px;
    margin-bottom: 8px;
    background: white;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.page-item:hover {
    background: #e3f2fd;
    transform: translateX(5px);
}

.page-item input[type="checkbox"] {
    transform: scale(1.1);
}

.page-title {
    flex: 1;
    font-weight: 500;
    color: #333;
}

.page-slug {
    color: #666;
    font-size: 12px;
    background: #e9ecef;
    padding: 4px 8px;
    border-radius: 4px;
    font-family: monospace;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 40px;
    flex-wrap: wrap;
}

.submit-button, .reset-button {
    padding: 15px 30px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.submit-button {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.submit-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.reset-button {
    background: #6c757d;
    color: white;
}

.reset-button:hover {
    background: #545b62;
    transform: translateY(-2px);
}

.status-overview {
    background: white;
    border-radius: 12px;
    padding: 30px;
    margin-top: 40px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.status-overview h2 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 30px;
    font-size: 1.8rem;
}

.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.status-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    border-left: 4px solid #667eea;
}

.status-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
}

.status-icon.enabled {
    background: #28a745;
}

.status-icon.disabled {
    background: #dc3545;
}

.status-icon:not(.enabled):not(.disabled) {
    background: #667eea;
}

.status-info h3 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1rem;
}

.status-value {
    margin: 0;
    color: #666;
    font-weight: 600;
    font-size: 1.1rem;
}

/* Role Structure Styling */
.role-structure {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.role-item {
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid;
}

.role-item h3 {
    margin: 0 0 10px 0;
    font-size: 1.1rem;
    color: #333;
}

.role-item p {
    margin: 0;
    color: #666;
    font-size: 14px;
}

.admin-role {
    background: #e3f2fd;
    border-left-color: #2196f3;
}

.member-role {
    background: #e8f5e8;
    border-left-color: #4caf50;
}

.non-member-role {
    background: #fff3e0;
    border-left-color: #ff9800;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 0 15px;
    }
    
    .page-header h1 {
        font-size: 2rem;
    }
    
    .page-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-box {
        max-width: none;
    }
    
    .bulk-actions {
        justify-content: center;
    }
    
    .form-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .submit-button, .reset-button {
        width: 100%;
        max-width: 300px;
        justify-content: center;
    }
    
    .status-grid {
        grid-template-columns: 1fr;
    }
    
    .role-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- JavaScript for functionality -->
<script>
jQuery(document).ready(function($) {
    
    // Update counts
    function updateCounts() {
        // Page count
        const selectedPages = $('input[name="restricted_pages[]"]:checked').length;
        const totalPages = $('input[name="restricted_pages[]"]').length;
        
        $('.page-count').text(`${selectedPages} of ${totalPages} pages selected`);
    }
    
    // Search functionality
    $('#page-search').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        $('input[name="restricted_pages[]"]').each(function() {
            const pageTitle = $(this).siblings('.page-title').text().toLowerCase();
            const pageSlug = $(this).siblings('.page-slug').text().toLowerCase();
            
            if (pageTitle.includes(searchTerm) || pageSlug.includes(searchTerm)) {
                $(this).closest('.page-item').show();
            } else {
                $(this).closest('.page-item').hide();
            }
        });
    });
    
    // Update counts on checkbox changes
    $('input[type="checkbox"]').on('change', updateCounts);
    
    // Reset settings
    $('#reset-settings').on('click', function() {
        if (confirm('Are you sure you want to reset all settings to defaults?')) {
            // Reset form
            $('#page-manager-form')[0].reset();
            updateCounts();
        }
    });
    
    // Initialize
    updateCounts();
});
</script>

<?php get_footer(); ?> 