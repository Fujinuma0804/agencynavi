<?php
$dp_options = get_design_plus_option();
$active_sidebar = get_active_sidebar();
get_header();
?>
<?php
get_template_part('template-parts/page-header');
get_template_part('template-parts/breadcrumb');
?>

<div class="custom-tablepress-container">
<?php
    // Display table with all controls disabled
    echo do_shortcode('[table id=1 use_html=true
        edit_link_url=false
        datatables_paginate=false
        datatables_lengthchange=false
        datatables_filter=false
        datatables_info=false
        datatables_sort=false /]');
    ?>
</div>

<?php get_footer(); ?>

<style>
/* TablePress Container */
.custom-tablepress-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    overflow-x: auto;
}

/* Table Structure */
.tablepress {
    font-family: "Meiryo UI", sans-serif;
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin: 30px 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

/* Header Styling */
.tablepress thead th {
    background-color: #42210b;
    color: white;
    font-weight: normal;
    padding: 15px 20px;
    position: sticky;
    top: 0;
    border: none !important;
    vertical-align: middle;
}

/* Cell Styling */
.tablepress tbody td {
    padding: 15px 20px;
    border-bottom: 1px solid #e0e0e0;
    vertical-align: top;
    line-height: 1.5;
}

/* Remove all vertical borders */
.tablepress td,
.tablepress th {
    border-left: none !important;
    border-right: none !important;
}

/* Row Coloring */
.tablepress tbody tr:nth-child(even) {
    background-color: #f8f8f8;
}

.tablepress tbody tr:hover {
    background-color: #f0f0f0;
}

/* Hyperlink Styling */
.tablepress a {
    color: #0066cc;
    text-decoration: none;
    transition: color 0.2s;
}

.tablepress a:hover {
    color: #004499;
    text-decoration: underline;
}

/* Responsive Table */
.tablepress-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 40px;
}

/* Hide all TablePress controls */
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter,
.dataTables_wrapper .dataTables_info,
.dataTables_wrapper .dataTables_paginate,
.tablepress .edit-link {
    display: none !important;
}
caption {
    display: none;
}
</style>
