@once
    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" defer></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js" defer></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js" defer></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" defer></script>
        <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js" defer></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js" defer></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js" defer></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js" defer></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js" defer></script>
        <script>
            // Helper DataTables Bootstrap 5 dengan tombol Copy / Excel / PDF.
            window.skDataTable = function (selector, options) {
                options = options || {};

                var $ = window.jQuery;
                if (!$ || !$.fn || !$.fn.DataTable) {
                    return null;
                }

                var target = $(selector);
                if (!target.length || $.fn.DataTable.isDataTable(selector)) {
                    return null;
                }

                var title = options.title || 'Smart Koperasi';
                var numberingColumn = options.numberingColumn;
                var hasNumbering = numberingColumn !== undefined && numberingColumn !== null;
                var exportOptions = {
                    columns: ':not(.no-export)',
                };

                // Penomoran ekspor mengikuti urutan tampil, bukan urutan asli data.
                if (hasNumbering) {
                    exportOptions.format = {
                        body: function (data, row, column) {
                            return column === numberingColumn ? row + 1 : data;
                        },
                    };
                }

                var buttons = options.buttons === false ? [] : [
                    {
                        extend: 'copy',
                        text: '<i class="bi bi-clipboard"></i> Copy',
                        className: 'btn btn-sm btn-outline-secondary',
                        exportOptions: exportOptions,
                    },
                    {
                        extend: 'excelHtml5',
                        text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                        className: 'btn btn-sm btn-outline-success',
                        title: title,
                        exportOptions: exportOptions,
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                        className: 'btn btn-sm btn-outline-danger',
                        title: title,
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: exportOptions,
                    },
                ];

                var config = {
                    dom: "<'row g-2 align-items-center mb-2'<'col-sm-auto'l><'col-sm-auto'B><'col-sm-auto ms-sm-auto'f>>" +
                        "t" +
                        "<'row g-2 align-items-center mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                    pageLength: options.pageLength || 10,
                    lengthMenu: [5, 10, 25, 50, 100],
                    order: options.order || [],
                    responsive: false,
                    autoWidth: false,
                    buttons: buttons,
                    language: {
                        search: 'Cari:',
                        searchPlaceholder: 'Ketik untuk mencari...',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        infoFiltered: '(difilter dari _MAX_ data)',
                        zeroRecords: 'Data tidak ditemukan',
                        emptyTable: 'Belum ada data',
                        paginate: {
                            previous: '‹',
                            next: '›',
                        },
                    },
                };

                var columnDefs = options.columnDefs ? options.columnDefs.slice() : [];
                if (hasNumbering) {
                    columnDefs.push({ targets: numberingColumn, orderable: false });
                }
                if (columnDefs.length) {
                    config.columnDefs = columnDefs;
                }

                var drawCallback = options.drawCallback;
                if (hasNumbering) {
                    config.drawCallback = function () {
                        var api = this.api();
                        var start = api.page.info().start;
                        api.column(numberingColumn, { page: 'current' }).nodes().each(function (cell, i) {
                            cell.innerHTML = start + i + 1;
                        });
                        if (typeof drawCallback === 'function') {
                            drawCallback.call(this);
                        }
                    };
                } else if (typeof drawCallback === 'function') {
                    config.drawCallback = drawCallback;
                }

                return target.DataTable(config);
            };
        </script>
    @endpush
@endonce
