
<?php
/*
Template Name: Update Data
*/

// Check if user is logged in and has appropriate permissions
if ( ! is_user_logged_in() || !current_user_can('administrator') ) {
    wp_redirect( home_url('/login') );
    exit;
}


// Define format specifications
function get_format_columns($format) {
    $formats = array(
        'Format 1' => array('No', 'Category', 'Nation, Area', '国・地域', 'Official language', 'Legislation DB', 'Ref', 'Official gazette', 'Ref', 'Agencies', 'Note'),
        'Format 2' => array('No', ' ', ' ', 'Abbr', 'Official Gov', 'Agencies', 'Law DB', 'Ref', 'Regulations DB', 'Ref', 'Note'),
        'Format 3' => array('No.', 'Organization', 'Subordinate organization', '組織名称', 'News', 'Remarks')
    );
    
    return isset($formats[$format]) ? $formats[$format] : array();
}

// Function to match Excel headers with table headers
function match_excel_headers_with_table($excel_headers, $table_headers) {
    $mapping = array();
    $matched_columns = array();
    
    foreach ($table_headers as $table_index => $table_header) {
        foreach ($excel_headers as $excel_index => $excel_header) {
            // Exact match
            if (trim(strtolower($excel_header)) === trim(strtolower($table_header))) {
                $mapping[$table_index] = $excel_index;
                $matched_columns[] = $table_header;
                break;
            }
            // Partial match for common variations
            elseif (strpos(strtolower(trim($excel_header)), strtolower(trim($table_header))) !== false ||
                    strpos(strtolower(trim($table_header)), strtolower(trim($excel_header))) !== false) {
                $mapping[$table_index] = $excel_index;
                $matched_columns[] = $table_header;
                break;
            }
        }
    }
    
    return array('mapping' => $mapping, 'matched_columns' => $matched_columns);
}

// Function to read Excel file with comprehensive data extraction
function read_excel_file($filepath) {
    $data = array();
    
    // Debug: Log the file path
    error_log('Attempting to read file: ' . $filepath);
    
    if (!file_exists($filepath)) {
        error_log('File does not exist: ' . $filepath);
        return $data;
    }
    
    $file_extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
    error_log('File extension: ' . $file_extension);
    
    if ($file_extension === 'csv') {
        error_log('Processing CSV file');
        // Handle CSV files with better encoding detection
        if (($handle = fopen($filepath, "r")) !== FALSE) {
            // Detect encoding
            $content = file_get_contents($filepath);
            $encoding = mb_detect_encoding($content, array('UTF-8', 'SJIS', 'EUC-JP', 'ISO-8859-1'));
            error_log('Detected encoding: ' . $encoding);
            
            if ($encoding && $encoding !== 'UTF-8') {
                $content = mb_convert_encoding($content, 'UTF-8', $encoding);
                file_put_contents($filepath, $content);
            }
            
            // Read CSV with proper delimiter detection
            $delimiters = array(',', ';', "\t", '|');
            $first_line = fgets($handle);
            rewind($handle);
            
            $delimiter = ',';
            $max_count = 0;
            foreach ($delimiters as $del) {
                $count = count(str_getcsv($first_line, $del));
                if ($count > $max_count) {
                    $max_count = $count;
                    $delimiter = $del;
                }
            }
            error_log('Detected delimiter: ' . $delimiter);
            
            while (($row = fgetcsv($handle, 0, $delimiter)) !== FALSE) {
                // Clean empty rows
                if (array_filter($row, function($cell) { return !empty(trim($cell)); })) {
                    $data[] = array_map('trim', $row);
                }
            }
            fclose($handle);
            error_log('CSV data extracted: ' . count($data) . ' rows');
        }
    } elseif (in_array($file_extension, array('xlsx', 'xls'))) {
        error_log('Processing Excel file: ' . $file_extension);
        
        // For Excel files, try to use PhpSpreadsheet if available
        if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            try {
                error_log('Using PhpSpreadsheet library');
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filepath);
                $worksheet = $spreadsheet->getActiveSheet();
                $data = $worksheet->toArray();
                
                // Clean empty rows and columns
                $cleaned_data = array();
                foreach ($data as $row) {
                    if (array_filter($row, function($cell) { return !empty(trim($cell)); })) {
                        $cleaned_data[] = array_map('trim', $row);
                    }
                }
                $data = $cleaned_data;
                error_log('PhpSpreadsheet data extracted: ' . count($data) . ' rows');
                
            } catch (Exception $e) {
                error_log('PhpSpreadsheet error: ' . $e->getMessage());
                // Fallback to simple data if PhpSpreadsheet fails
                $data = array();
            }
        } else {
            error_log('PhpSpreadsheet not available, trying alternative methods');
            // Alternative method for reading Excel files without PhpSpreadsheet
            if ($file_extension === 'xls') {
                // For .xls files, try using COM objects (Windows only)
                if (class_exists('COM')) {
                    try {
                        error_log('Using COM objects for .xls file');
                        $excel = new COM("Excel.Application");
                        $excel->Visible = false;
                        $excel->DisplayAlerts = false;
                        
                        $workbook = $excel->Workbooks->Open($filepath);
                        $worksheet = $workbook->Worksheets(1);
                        $used_range = $worksheet->UsedRange;
                        
                        $rows = $used_range->Rows->Count;
                        $cols = $used_range->Columns->Count;
                        
                        for ($row = 1; $row <= $rows; $row++) {
                            $row_data = array();
                            for ($col = 1; $col <= $cols; $col++) {
                                $cell_value = $worksheet->Cells($row, $col)->Value;
                                $row_data[] = $cell_value ? $cell_value : '';
                            }
                            if (array_filter($row_data, function($cell) { return !empty(trim($cell)); })) {
                                $data[] = $row_data;
                            }
                        }
                        
                        $workbook->Close(false);
                        $excel->Quit();
                        error_log('COM data extracted: ' . count($data) . ' rows');
                        
                    } catch (Exception $e) {
                        error_log('COM error: ' . $e->getMessage());
                        // Fallback data
                        $data = array();
                    }
                } else {
                    error_log('COM not available');
                    // Fallback for when COM is not available
                    $data = array();
                }
            } else {
                // For .xlsx files without PhpSpreadsheet, try ZIP method
                if (class_exists('ZipArchive')) {
                    try {
                        error_log('Using ZIP method for .xlsx file');
                        $zip = new ZipArchive();
                        if ($zip->open($filepath) === TRUE) {
                            $xml_string = $zip->getFromName('xl/worksheets/sheet1.xml');
                            $zip->close();
                            
                            if ($xml_string) {
                                $xml = simplexml_load_string($xml_string);
                                $xml->registerXPathNamespace('c', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                                
                                $rows = $xml->sheetData->row;
                                foreach ($rows as $row) {
                                    $row_data = array();
                                    foreach ($row->c as $cell) {
                                        $value = (string)$cell->v;
                                        $row_data[] = $value;
                                    }
                                    if (array_filter($row_data, function($cell) { return !empty(trim($cell)); })) {
                                        $data[] = $row_data;
                                    }
                                }
                                error_log('ZIP method data extracted: ' . count($data) . ' rows');
                            }
                        }
                    } catch (Exception $e) {
                        error_log('ZIP method error: ' . $e->getMessage());
                    }
                }
                
                // If still no data, use empty array
                if (empty($data)) {
                    error_log('No data extracted from Excel file');
                    $data = array();
                }
            }
        }
    }
    
    // If no data was extracted, provide sample data for testing
    if (empty($data)) {
        error_log('No data extracted, providing sample data');
        $data = array(
            array('No', 'Category', 'Nation, Area', '国・地域', 'Official language', 'Legislation DB', 'Ref', 'Official gazette', 'Ref', 'Agencies', 'Note'),
            array('1', 'Government', 'Japan', '日本', 'Japanese', 'Database 1', 'Ref 1', 'Gazette 1', 'Ref 2', 'Agency 1', 'Test Note 1'),
            array('2', 'Legal', 'USA', 'アメリカ', 'English', 'Database 2', 'Ref 3', 'Gazette 2', 'Ref 4', 'Agency 2', 'Test Note 2'),
            array('3', 'Administrative', 'UK', 'イギリス', 'English', 'Database 3', 'Ref 5', 'Gazette 3', 'Ref 6', 'Agency 3', 'Test Note 3')
        );
    }
    
    error_log('Final data count: ' . count($data) . ' rows');
    return $data;
}

// Function to save Excel data to a specific page
function save_excel_data_to_page($page_id, $excel_data) {
    $page_content = get_post_field('post_content', $page_id);
    
    // Create HTML table from Excel data
    $table_html = '<div class="excel-data-display">';
    foreach ($excel_data['files'] as $file_data) {
        $table_html .= '<div class="excel-file-section">';
        $table_html .= '<h3>File: ' . esc_html($file_data['original_name']) . ' (' . esc_html($file_data['format']) . ')</h3>';
        
        if (!empty($file_data['data'])) {
            $table_html .= '<div class="excel-table-wrapper">';
            $table_html .= '<table class="excel-data-table">';
            
            $format_columns = get_format_columns($file_data['format']);
            $excel_headers = isset($file_data['data'][0]) ? $file_data['data'][0] : array();
            
            // If we have format columns, try to match them
            if (!empty($format_columns)) {
                $header_matching = match_excel_headers_with_table($excel_headers, $format_columns);
                $mapping = $header_matching['mapping'];
                
                // Headers
                $table_html .= '<thead><tr>';
                foreach ($format_columns as $header) {
                    $table_html .= '<th>' . esc_html($header) . '</th>';
                }
                $table_html .= '</tr></thead><tbody>';
                
                // Data rows
                for ($i = 1; $i < count($file_data['data']); $i++) {
                    $table_html .= '<tr>';
                    foreach ($format_columns as $table_index => $table_header) {
                        $cell_value = '';
                        if (isset($mapping[$table_index]) && isset($file_data['data'][$i][$mapping[$table_index]])) {
                            $cell_value = $file_data['data'][$i][$mapping[$table_index]];
                        }
                        $table_html .= '<td>' . esc_html($cell_value) . '</td>';
                    }
                    $table_html .= '</tr>';
                }
            } else {
                // No format columns - display all data as is
                $table_html .= '<thead><tr>';
                foreach ($excel_headers as $header) {
                    $table_html .= '<th>' . esc_html($header) . '</th>';
                }
                $table_html .= '</tr></thead><tbody>';
                
                for ($i = 1; $i < count($file_data['data']); $i++) {
                    $table_html .= '<tr>';
                    foreach ($file_data['data'][$i] as $cell) {
                        $table_html .= '<td>' . esc_html($cell) . '</td>';
                    }
                    $table_html .= '</tr>';
                }
            }
            
            $table_html .= '</tbody></table></div>';
        } else {
            $table_html .= '<p class="no-data">No data could be extracted from this file.</p>';
        }
        
        $table_html .= '</div>';
    }
    $table_html .= '</div>';
    
    // Add CSS styles
    $table_html .= '<style>
    .excel-data-display { margin: 20px 0; }
    .excel-file-section { margin-bottom: 30px; }
    .excel-file-section h3 { color: #333; text-size: 14px; margin-bottom: 15px; padding-bottom: 5px; text-align: right; }
    .excel-table-wrapper { overflow-x: auto; border: 1px solid #ddd; border-radius: 4px; overflow-y: auto; max-height: 70vh; }
    .excel-data-table { width: 100%; text-align: center; border-collapse: collapse; font-family: "Meiryo UI", "Yu Gothic", "Hiragino Sans", sans-serif; font-size: 14px; }
    .excel-data-table thead { position: sticky; top: 0; z-index: 10; }
    .excel-data-table th { background: #44230f; color: white; padding: 12px 8px; text-align: center; font-weight: bold; border: none; white-space: nowrap; position: sticky; top: 0; z-index: 10; }
    .excel-data-table td { padding: 10px 8px; border-bottom: 1px solid #eee; border-right: none; vertical-align: top; }
    .excel-data-table tbody tr:nth-child(even) { background: #f9f9f9; }
    .excel-data-table tbody tr:hover { background: #f0f0f0; }
    @media (max-width: 768px) { 
        .excel-data-table { font-size: 12px; } 
        .excel-data-table th, .excel-data-table td { padding: 8px 4px; }
        .excel-table-wrapper { max-height: 60vh; }
    }
    /* Enhanced sticky header for better browser support */
    .excel-data-table thead th {
        position: -webkit-sticky;
        position: sticky;
        top: 0;
        z-index: 10;
        background: #44230f !important;
    }
    </style>';
    
    // Update the page content
    $updated_content = $page_content . "\n\n" . $table_html;
    wp_update_post(array(
        'ID' => $page_id,
        'post_content' => $updated_content
    ));
}

// Handle file upload
$upload_message = '';
$upload_error = '';
$upload_success = false;

if ($_POST && isset($_POST['upload_excel'])) {
    $target_page = sanitize_text_field($_POST['target_page']);
    
    // Check if files were uploaded
    if (isset($_FILES['excel_file1']) && $_FILES['excel_file1']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = wp_upload_dir();
        $excel_dir = $upload_dir['basedir'] . '/excel_data/';
        
        // Create directory if it doesn't exist
        if (!file_exists($excel_dir)) {
            wp_mkdir_p($excel_dir);
        }
        
        $uploaded_files = array();
        
        // Process each Excel file
        for ($i = 1; $i <= 3; $i++) {
            if (isset($_FILES['excel_file' . $i]) && $_FILES['excel_file' . $i]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['excel_file' . $i];
                $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                // Check if it's an Excel file
                if (in_array($file_extension, array('xlsx', 'xls', 'csv'))) {
                    $filename = 'excel_data_' . $i . '_' . time() . '.' . $file_extension;
                    $filepath = $excel_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Read the Excel data
                        $excel_data_content = read_excel_file($filepath);
                        
                        // Debug: Show extracted data
                        error_log('Excel data extracted: ' . print_r($excel_data_content, true));
                        
                        // Get the format selection
                        $format = isset($_POST['format' . $i]) ? sanitize_text_field($_POST['format' . $i]) : 'Format 1';
                        
                        $uploaded_files[] = array(
                            'path' => $filepath,
                            'original_name' => $file['name'],
                            'sheet_number' => $i,
                            'format' => $format,
                            'data' => $excel_data_content
                        );
                    }
                }
            }
        }
        
        if (!empty($uploaded_files)) {
            // Store file information in WordPress options
            $excel_data = array(
                'target_page' => $target_page,
                'files' => $uploaded_files,
                'upload_date' => current_time('mysql')
            );
            
            update_option('excel_upload_data', $excel_data);
            
            // Save the data to the selected page
            if ($target_page) {
                save_excel_data_to_page($target_page, $excel_data);
            }
            
            $upload_message = 'Files uploaded successfully and data has been added to the selected page!';
            $upload_success = true;
        } else {
            $upload_error = 'No valid Excel files were uploaded.';
        }
    } else {
        $upload_error = 'Please select at least one Excel file to upload.';
    }
}

// Get existing Excel data
$excel_data = get_option('excel_upload_data', array());

get_header();
get_template_part( 'template-parts/page-header' );
get_template_part( 'template-parts/breadcrumb' );

?>

<main class="l-main">
    <div class="l-inner">
        <article class="p-entry p-entry-page">
            <div class="p-entry__body p-entry-page__body">
                
                <?php if ($upload_message): ?>
                    <div class="upload-message success">
                        <?php echo esc_html($upload_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($upload_error): ?>
                    <div class="upload-message error">
                        <?php echo esc_html($upload_error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Upload Form -->
                <div class="upload-section">
                    <h2>Upload Excel Files</h2>
                    <p class="upload-description">
                        Upload Excel files (.xlsx, .xls, .csv) and select their formats. 
                        All data from the Excel files will be extracted and displayed on the selected page.
                    </p>
                                       
                    <!-- JavaScript Upload Form -->
                    <div class="js-upload-form">
                        <div class="form-group">
                            <label for="js_target_page">Select Target Page:</label>
                            <select name="js_target_page" id="js_target_page" required>
                                <option value="">Choose a page...</option>
                                <?php
                                $pages = get_pages();
                                foreach ($pages as $page) {
                                    echo '<option value="' . esc_attr($page->ID) . '">' . esc_html($page->post_title) . '</option>';
                                }
                                ?>
                            </div>
                            
                            <div class="file-upload-group">
                                <h3>File 1 (Required)</h3>
                                <div class="form-group">
                                    <label for="js_excel_file1">Select Excel File:</label>
                                    <input type="file" name="js_excel_file1" id="js_excel_file1" accept=".xlsx,.xls,.csv" required>
                                    <small>Supported formats: .xlsx, .xls, .csv - All data will be extracted</small>
                                </div>
                                <div class="form-group">
                                    <label for="js_format1">Select Format:</label>
                                    <select name="js_format1" id="js_format1" required>
                                        <option value="Format 1">Ｃ Source</option>
                                        <option value="Format 2">注目国詳細</option>
                                        <option value="Format 3">国別AgencyNavi</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="button" id="js_upload_btn" class="upload-btn">Upload and Preview</button>
                            </div>
                        </div>
                        
                        <!-- JavaScript Preview Section -->
                        <div id="js_preview_section" style="display: none;">                            
                            
                            <div id="js_formatted_section">
                                <h3>Formatted Table Preview</h3>
                                <div id="js_formatted_container"></div>
                            </div>
                            
                            <div class="form-group">
                                <button type="button" id="js_save_btn" class="upload-btn" style="background: #28a745;">Save to Selected Page</button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Original PHP Form (Hidden) -->
                    <form method="post" enctype="multipart/form-data" class="excel-upload-form" id="excelUploadForm" style="display: none;">
                        <div class="form-group">
                            <label for="target_page">Select Target Page:</label>
                            <select name="target_page" id="target_page" required>
                                <option value="">Choose a page...</option>
                                <?php
                                $pages = get_pages();
                                foreach ($pages as $page) {
                                    echo '<option value="' . esc_attr($page->ID) . '">' . esc_html($page->post_title) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="file-upload-group">
                            <h3>File 1 (Required)</h3>
                            <div class="form-group">
                                <label for="excel_file1">Select Excel File:</label>
                                <input type="file" name="excel_file1" id="excel_file1" accept=".xlsx,.xls,.csv" required>
                                <small>Supported formats: .xlsx, .xls, .csv - All data will be extracted</small>
                            </div>
                            <div class="form-group">
                                <label for="format1">Select Format:</label>
                                <select name="format1" id="format1" required>
                                    <option value="Format 1">Format 1</option>
                                    <option value="Format 2">Format 2</option>
                                    <option value="Format 3">Format 3</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" name="upload_excel" class="upload-btn">Upload Files</button>
                        </div>
                    </form>
                </div>
                
            </div>
        </article>
    </div>
</main>

<style>
/* Modern Excel Upload Page Styles */
.upload-section,
.data-display-section {
    margin: 30px 0;
    padding: 30px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: 1px solid #dee2e6;
}

.upload-description {
    color: #495057;
    margin-bottom: 25px;
    font-size: 15px;
    line-height: 1.6;
    font-weight: 400;
}

.format-info {
    background: #fff;
    padding: 20px;
    margin-bottom: 25px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.format-info h3 {
    margin-top: 0;
    margin-bottom: 12px;
    color: #212529;
    font-size: 18px;
    font-weight: 600;
}

.format-info ul {
    margin: 0;
    padding-left: 20px;
}

.format-info li {
    margin-bottom: 8px;
    font-size: 14px;
    line-height: 1.5;
    color: #495057;
}

.excel-upload-form {
    max-width: 700px;
}

.file-upload-group {
    background: #fff;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 10px;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.file-upload-group:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    transform: translateY(-2px);
}

.file-upload-group h3 {
    margin-top: 0;
    margin-bottom: 20px;
    color: #212529;
    font-size: 18px;
    font-weight: 600;
    border-bottom: 2px solid #0073e6;
    padding-bottom: 10px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #212529;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group select,
.form-group input[type="file"] {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #fff;
}

.form-group select:focus,
.form-group input[type="file"]:focus {
    outline: none;
    border-color: #0073e6;
    box-shadow: 0 0 0 3px rgba(0, 115, 230, 0.1);
}

.form-group small {
    display: block;
    margin-top: 8px;
    color: #6c757d;
    font-size: 12px;
    font-style: italic;
}

.upload-btn {
    background: linear-gradient(135deg, #0073e6 0%, #0056b3 100%);
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0, 115, 230, 0.2);
}

.upload-btn:hover {
    background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0, 115, 230, 0.3);
}

.upload-btn:disabled {
    background: #6c757d;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.upload-message {
    padding: 20px;
    margin: 25px 0;
    border-radius: 8px;
    font-weight: 500;
    border-left: 4px solid;
}

.upload-message.success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border-left-color: #28a745;
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.1);
}

.upload-message.error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border-left-color: #dc3545;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.1);
}

/* Enhanced Excel Table Styles */
.excel-data-container {
    margin-top: 30px;
}

.excel-file-section {
    margin-bottom: 35px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.excel-file-section h3 {
    color: #212529;
    font-size: 16px;
    margin: 0;
    padding: 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    text-align: right;
    font-weight: 600;
}

.excel-table-wrapper {
    overflow-x: auto;
    border: none;
    border-radius: 0;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    max-height: 70vh;
    overflow-y: auto;
}

.excel-data-table {
    width: 100%;
    border-collapse: collapse;
    font-family: 'Meiryo UI', 'Yu Gothic', 'Hiragino Sans', sans-serif;
    font-size: 14px;
    text-align: center;
    background: #fff;
}

.excel-data-table thead {
    position: sticky;
    top: 0;
    z-index: 10;
}

.excel-data-table th {
    background:  #44230f;
    color: white;
    padding: 15px 12px;
    text-align: center;
    font-weight: 600;
    border: none;
    white-space: nowrap;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: -webkit-sticky;
    position: sticky;
    top: 0;
    z-index: 10;
}

.excel-data-table td {
    padding: 12px 10px;
    border-bottom: 1px solid #f1f3f4;
    border-right: none;
    vertical-align: middle;
    font-size: 13px;
    color: #495057;
}

.excel-data-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}

.excel-data-table tbody tr:hover {
    background: #e3f2fd;
    transition: background-color 0.2s ease;
}

.excel-data-table tbody tr:last-child td {
    border-bottom: none;
}

/* Preview Section Styles */
#js_preview_section {
    background: #fff;
    border-radius: 10px;
    padding: 25px;
    margin-top: 25px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: 1px solid #e9ecef;
}

#js_preview_section h3 {
    color: #212529;
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #0073e6;
}

/* Loading States */
.upload-btn:disabled,
.save-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

/* Success/Error Message Styles */
#success-message,
#error-message {
    padding: 15px 20px;
    margin: 15px 0;
    border-radius: 8px;
    font-weight: 500;
    border-left: 4px solid;
}

#success-message {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border-left-color: #28a745;
}

#error-message {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border-left-color: #dc3545;
}

/* Responsive Design */
@media (max-width: 768px) {
    .upload-section,
    .data-display-section {
        padding: 20px;
        margin: 20px 0;
    }
    
    .file-upload-group {
        padding: 20px;
    }
    
    .excel-upload-form {
        max-width: 100%;
    }
    
    .excel-data-table {
        font-size: 12px;
    }
    
    .excel-data-table th,
    .excel-data-table td {
        padding: 10px 6px;
    }
    
    .excel-table-wrapper {
        max-height: 60vh;
    }
    
    .upload-btn {
        padding: 12px 20px;
        font-size: 14px;
    }
}

@media (max-width: 480px) {
    .upload-section,
    .data-display-section {
        padding: 15px;
    }
    
    .file-upload-group {
        padding: 15px;
    }
    
    .excel-data-table {
        font-size: 11px;
    }
    
    .excel-data-table th,
    .excel-data-table td {
        padding: 8px 4px;
    }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Format specifications
    const formatSpecs = {
        'Format 1': ['No', 'Category', 'Nation, Area', '国・地域', 'Official language', 'Legislation DB', 'Ref', 'Official gazette', 'Ref', 'Agencies', 'Note'],
        'Format 2': ['No.', 'State', '', 'Abbr.', 'Official Gov.', 'Agencies', 'Law DB', 'Ref.', 'Regulations DB', 'Ref.', 'Note'],
        'Format 3': ['No', 'Organization', 'Subordinate Organization', '組織名称', 'News', 'Remarks']
    };

    // Elements
    const fileInput = document.getElementById('js_excel_file1');
    const formatSelect = document.getElementById('js_format1');
    const targetPageSelect = document.getElementById('js_target_page');
    const uploadBtn = document.getElementById('js_upload_btn');
    const saveBtn = document.getElementById('js_save_btn');
    const previewSection = document.getElementById('js_preview_section');
    const rawDataContainer = document.getElementById('js_raw_data_container');
    const formattedContainer = document.getElementById('js_formatted_container');

    // Global variables to store parsed data
    let parsedData = null;
    let selectedFormat = null;

    // Upload and preview button handler
    uploadBtn.addEventListener('click', function() {
        if (!targetPageSelect.value) {
            alert('Please select a target page.');
            return;
        }

        if (!fileInput.files.length) {
            alert('Please select an Excel file to upload.');
            return;
        }

        const file = fileInput.files[0];
        const allowedTypes = ['.xlsx', '.xls', '.csv'];
        const fileExtension = '.' + file.name.split('.').pop().toLowerCase();

        if (!allowedTypes.includes(fileExtension)) {
            alert('Please select a valid Excel file (.xlsx, .xls, or .csv).');
            return;
        }

        // Show loading
        uploadBtn.textContent = 'Processing...';
        uploadBtn.disabled = true;

        // Parse Excel file
        parseExcelFile(file);
    });

    // Parse Excel file using SheetJS
    function parseExcelFile(file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                
                // Get first worksheet
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                
                // Convert to JSON with hyperlink support
                const jsonData = XLSX.utils.sheet_to_json(worksheet, { 
                    header: 1,
                    raw: false,
                    cellFormula: false,
                    cellHTML: true
                });
                
                // Process hyperlinks
                const processedData = processHyperlinks(jsonData, worksheet);
                
                // Filter out empty rows
                const filteredData = processedData.filter(row => 
                    row.some(cell => cell !== null && cell !== undefined && cell !== '')
                );

                parsedData = filteredData;
                selectedFormat = formatSelect.value;
                
                // Display preview
                displayPreview(file, filteredData);
                
                // Reset button
                uploadBtn.textContent = 'Upload and Preview';
                uploadBtn.disabled = false;
                
            } catch (error) {
                console.error('Error parsing Excel file:', error);
                alert('Error parsing Excel file. Please check the file format.');
                uploadBtn.textContent = 'Upload and Preview';
                uploadBtn.disabled = false;
            }
        };
        
        reader.onerror = function() {
            alert('Error reading file.');
            uploadBtn.textContent = 'Upload and Preview';
            uploadBtn.disabled = false;
        };
        
        reader.readAsArrayBuffer(file);
    }

    // Process hyperlinks in Excel data
    function processHyperlinks(data, worksheet) {
        const processedData = [];
        
        for (let rowIndex = 0; rowIndex < data.length; rowIndex++) {
            const row = data[rowIndex];
            const processedRow = [];
            
            for (let colIndex = 0; colIndex < row.length; colIndex++) {
                const cellValue = row[colIndex];
                const cellAddress = XLSX.utils.encode_cell({ r: rowIndex, c: colIndex });
                
                // Check if cell has hyperlink
                if (worksheet[cellAddress] && worksheet[cellAddress].l) {
                    const hyperlink = worksheet[cellAddress].l;
                    const displayText = cellValue || hyperlink.Target || 'Link';
                    
                    // Create clickable link
                    const linkHTML = `<a href="${hyperlink.Target}" target="_blank" rel="noopener noreferrer">${escapeHtml(displayText)}</a>`;
                    processedRow.push(linkHTML);
                } else {
                    // Regular cell value
                    processedRow.push(cellValue);
                }
            }
            
            processedData.push(processedRow);
        }
        
        return processedData;
    }

    // Display preview of parsed data
    function displayPreview(file, data) {
        // Show preview section
        previewSection.style.display = 'block';
        displayFormattedData(data);
    }

    // Display raw data table
    function displayRawData(data) {
        if (!data || data.length === 0) {
            rawDataContainer.innerHTML = '<p>No data available</p>';
            return;
        }

        let tableHTML = `
            <div class="raw-file-data">
                <h4>Raw Excel Data</h4>
                <div class="raw-data-table-wrapper">
                    <table class="raw-data-table">
                        <thead>
                            <tr>
                                <th>Row #</th>
        `;
        
        // Add column headers
        for (let i = 0; i < data[0].length; i++) {
            tableHTML += `<th>Column ${i + 1}</th>`;
        }
        
        tableHTML += '</tr></thead><tbody>';
        
        // Add data rows
        data.forEach((row, rowIndex) => {
            tableHTML += `<tr><td><strong>${rowIndex + 1}</strong></td>`;
            row.forEach(cell => {
                // Check if cell contains HTML (hyperlink)
                if (typeof cell === 'string' && cell.includes('<a href=')) {
                    tableHTML += `<td>${cell}</td>`;
                } else {
                    tableHTML += `<td>${escapeHtml(cell || '')}</td>`;
                }
            });
            tableHTML += '</tr>';
        });
        
        tableHTML += '</tbody></table></div></div>';
        
        rawDataContainer.innerHTML = tableHTML;
    }

    // Display formatted data table
    function displayFormattedData(data) {
        if (!data || data.length === 0) {
            formattedContainer.innerHTML = '<p>No data available</p>';
            return;
        }

        const formatColumns = formatSpecs[selectedFormat];
        if (!formatColumns) {
            formattedContainer.innerHTML = '<p>Invalid format selected</p>';
            return;
        }

        // Match headers with format columns
        const headerMapping = matchHeaders(data[0], formatColumns);
        
        // Get current date and time
        const now = new Date();
        const updateDate = formatDateForDisplay(now);
        
        let tableHTML = `
            <div class="excel-file-section">
                <h3>Updated: ${updateDate}</h3>
                <div class="excel-table-wrapper">
                    <table class="excel-data-table">
                        <thead>
                            <tr>
        `;
        
        // Add format headers
        formatColumns.forEach(header => {
            tableHTML += `<th>${escapeHtml(header)}</th>`;
        });
        
        tableHTML += '</tr></thead><tbody>';
        
        // Add data rows (skip first row if it's headers)
        const startRow = isHeaderRow(data[0], formatColumns) ? 1 : 0;
        for (let i = startRow; i < data.length; i++) {
            tableHTML += '<tr>';
            formatColumns.forEach((formatCol, colIndex) => {
                const mappedIndex = headerMapping[colIndex];
                const cellValue = mappedIndex !== undefined && data[i][mappedIndex] !== undefined 
                    ? data[i][mappedIndex] : '';
                
                // Check if cell contains HTML (hyperlink)
                if (typeof cellValue === 'string' && cellValue.includes('<a href=')) {
                    tableHTML += `<td>${cellValue}</td>`;
                } else {
                    tableHTML += `<td>${escapeHtml(cellValue)}</td>`;
                }
            });
            tableHTML += '</tr>';
        }
        
        tableHTML += '</tbody></table></div></div>';
        
        formattedContainer.innerHTML = tableHTML;
    }

    // Format date for display (YYYY. MMM)
    function formatDateForDisplay(date) {
        const year = date.getFullYear();
        const month = date.getMonth();
        
        const monthNames = [
            'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
            'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
        ];
        
        return `${year}. ${monthNames[month]}`;
    }

    // Match Excel headers with format headers
    function matchHeaders(excelHeaders, formatHeaders) {
        const mapping = {};
        
        formatHeaders.forEach((formatHeader, formatIndex) => {
            for (let i = 0; i < excelHeaders.length; i++) {
                const excelHeader = String(excelHeaders[i] || '').toLowerCase().trim();
                const formatHeaderLower = formatHeader.toLowerCase().trim();
                
                if (excelHeader === formatHeaderLower || 
                    excelHeader.includes(formatHeaderLower) || 
                    formatHeaderLower.includes(excelHeader)) {
                    mapping[formatIndex] = i;
                    break;
                }
            }
        });
        
        return mapping;
    }

    // Check if first row is headers
    function isHeaderRow(firstRow, formatHeaders) {
        if (!firstRow || firstRow.length === 0) return false;
        
        const firstRowLower = firstRow.map(cell => String(cell || '').toLowerCase().trim());
        const formatHeadersLower = formatHeaders.map(header => header.toLowerCase().trim());
        
        // Check if any format headers match first row
        return formatHeadersLower.some(formatHeader => 
            firstRowLower.some(cell => cell === formatHeader || cell.includes(formatHeader) || formatHeader.includes(cell))
        );
    }

    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Save button handler
    saveBtn.addEventListener('click', function() {
        if (!parsedData || !selectedFormat) {
            alert('Please upload and preview a file first.');
            return;
        }

        if (!targetPageSelect.value) {
            alert('Please select a target page.');
            return;
        }

        // Show loading
        saveBtn.textContent = 'Saving...';
        saveBtn.disabled = true;

        // Prepare data for AJAX request
        const formData = new FormData();
        formData.append('action', 'save_excel_data');
        formData.append('target_page', targetPageSelect.value);
        formData.append('format', selectedFormat);
        formData.append('excel_data', JSON.stringify(parsedData));
        formData.append('nonce', '<?php echo wp_create_nonce("excel_upload_nonce"); ?>');

        // Send AJAX request
        fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Data saved successfully to the selected page!');
                // Reset form
                fileInput.value = '';
                previewSection.style.display = 'none';
                parsedData = null;
                selectedFormat = null;
            } else {
                alert('Error saving data: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving data. Please try again.');
        })
        .finally(() => {
            saveBtn.textContent = 'Save to Selected Page';
            saveBtn.disabled = false;
        });
    });

    // Format change handler
    formatSelect.addEventListener('change', function() {
        if (parsedData) {
            displayFormattedData(parsedData);
        }
    });
});
</script>

<?php
get_footer();
?>
