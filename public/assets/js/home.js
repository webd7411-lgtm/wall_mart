/* ========================================================================
   Home Js (lightweight)

   The old template file auto-initialised Owl/Morris/C3/Chart/sparkline
   widgets that this application does not use. Those libraries have been
   removed from the global layout to keep every page fast. Only the
   DataTable bootstrap that some pages rely on is kept here.
   ========================================================================= */

"use strict";

jQuery(document).ready(function ($) {
    // Auto-initialise DataTables on legacy "dataTable" tables.
    if ($('#dataTable').length && $.fn.DataTable && !$.fn.DataTable.isDataTable('#dataTable')) {
        $('#dataTable').DataTable();
    }
});
