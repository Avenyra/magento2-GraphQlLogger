define([
    'Magento_Ui/js/grid/columns/actions',
    'jquery',
    'Magento_Ui/js/modal/modal'
], function (Actions, $, modal) {
    'use strict';

    return Actions.extend({
        defaults: {
            bodyTmpl: 'ui/grid/cells/actions'
        },

        /**
         * Open slide-out modal with full formatted log details
         */
        defaultCallback: function (actionIndex, recordId, action) {
            var rows = this.source().get('data.items') || [],
                row = rows.find(function (item) {
                    return String(item.entity_id) === String(recordId);
                });

            if (!row) {
                return;
            }

            this.openSlideOut(row);
        },

        /**
         * @param {Object} row
         */
        openSlideOut: function (row) {
            var $container = $('#av-graphql-log-modal');

            if (!$container.length) {
                $container = $('<div id="av-graphql-log-modal"></div>').appendTo('body');
            }

            $container.html(this.buildHtml(row));

            modal({
                type: 'slide',
                responsive: true,
                title: 'Log Id : ' + this.escapeHtml(row.entity_id),
                buttons: []
            }, $container).openModal();
        },

        /**
         * @param {Object} row
         * @return {String}
         */
        buildHtml: function (row) {
            var duration = row.duration_ms !== null && row.duration_ms !== undefined ? row.duration_ms + ' ms' : 'N/A';
            var status = row.http_status ? $('<div/>').html(row.http_status).text().trim() : 'N/A';
            var isError = Number(status) >= 400;
            var statusColor = isError ? '#b91c1c' : '#15803d';
            var statusBg = isError ? '#fef2f2' : '#f0fdf4';

            var cardStyle = 'border:1px solid #e3e3e3; border-radius:4px; background:#fff; margin-bottom:16px; overflow:hidden;';
            var labelStyle = 'font-size:11px; text-transform:uppercase; letter-spacing:0.04em; color:#6b7280; font-weight:600; margin-bottom:4px;';
            var valStyle = 'font-size:13px; color:#1f2937; word-break:break-word;';

            var html = '<div style="padding: 10px 0;">';

            // Summary Card
            html += '<div style="' + cardStyle + ' max-width:960px;">';

            // Row 1: Request URL
            html += '<div style="padding:10px 14px; border-bottom:1px solid #e3e3e3; background:#fafafa; display:flex; align-items:center; gap:10px;">' +
                '<span style="font-size:11px; text-transform:uppercase; letter-spacing:0.04em; color:#6b7280; font-weight:600; white-space:nowrap;">Request URL</span>' +
                '<span style="font-family:monospace; font-size:13px; color:#1f2937; word-break:break-all;">' + this.escapeHtml(row.request_url || 'N/A') + '</span>' +
                '</div>';

            // Row 2: 6 equal columns
            html += '<div style="display:grid; grid-template-columns:repeat(6, 1fr); border-bottom:1px solid #e3e3e3;">';
            var row2 = [
                {label: 'Trace ID', value: row.trace_id || 'N/A', mono: true},
                {label: 'Client IP', value: row.client_ip || 'N/A', mono: true},
                {label: 'Store', value: row.store_code || 'N/A', mono: false},
                {label: 'Method / Status', value: (row.http_method || 'N/A') + ' / ' + status, badge: true},
                {label: 'Duration (ms)', value: duration, mono: false},
                {label: 'Created At', value: row.created_at || 'N/A', mono: false}
            ];
            row2.forEach(function (cell, idx) {
                var borderRight = idx < row2.length - 1 ? 'border-right:1px solid #e3e3e3;' : '';
                html += '<div style="padding:10px 12px; text-align:center; ' + borderRight + '">' +
                    '<div style="' + labelStyle + '">' + this.escapeHtml(cell.label) + '</div>';
                if (cell.badge) {
                    html += '<span style="display:inline-block; padding:2px 8px; border-radius:10px; font-size:12px; font-weight:600; color:' + statusColor + '; background:' + statusBg + ';">' +
                        this.escapeHtml(cell.value) + '</span>';
                } else {
                    html += '<div style="' + valStyle + (cell.mono ? ' font-family:monospace;' : '') + '">' + this.escapeHtml(cell.value) + '</div>';
                }
                html += '</div>';
            }.bind(this));
            html += '</div>';

            // Row 3: 50-50 Operation & All Operations
            html += '<div style="display:grid; grid-template-columns:1fr 1fr;">';
            html += '<div style="padding:12px 14px; text-align:center; border-right:1px solid #e3e3e3;">' +
                '<div style="' + labelStyle + '">Operation</div>' +
                '<div style="font-size:14px; color:#1f2937; word-break:break-word;">' + this.escapeHtml(row.top_level_operation_name || 'N/A') + '</div>' +
                '</div>';
            html += '<div style="padding:12px 14px; text-align:center;">' +
                '<div style="' + labelStyle + '">All Operations</div>' +
                '<div style="font-size:14px; color:#1f2937; word-break:break-word;">' + this.escapeHtml(row.operation_names || 'N/A') + '</div>' +
                '</div>';
            html += '</div>';

            html += '</div>';

            // Stacked Request & Response cards
            var preStyle = 'background:#f9fafb; border:1px solid #e5e7eb; padding:10px 12px; border-radius:4px; font-family:monospace; font-size:12px; line-height:1.5; color:#111827; white-space:pre-wrap; word-break:break-word; max-height:300px; overflow:auto; margin:0 0 14px 0;';
            var sectionHeaderStyle = 'padding:10px 14px; border-bottom:1px solid #e3e3e3; background:#fafafa; font-size:12px; text-transform:uppercase; letter-spacing:0.04em; color:#374151; font-weight:700;';

            // Request card
            html += '<div style="' + cardStyle + ' max-width:960px;">';
            html += '<div style="' + sectionHeaderStyle + '">Request</div>';
            html += '<div style="padding:14px;">' +
                '<div style="' + labelStyle + '">Headers</div>' +
                '<pre style="' + preStyle + '">' + this.escapeHtml(this.formatJson(row.request_headers)) + '</pre>' +
                '<div style="' + labelStyle + '">Variables</div>' +
                '<pre style="' + preStyle + '">' + this.escapeHtml(this.formatJson(row.request_variables)) + '</pre>' +
                '<div style="' + labelStyle + '">Body</div>' +
                '<pre style="' + preStyle + ' margin-bottom:0;">' + this.escapeHtml(row.request_body || 'N/A') + '</pre>' +
                '</div></div>';

            // Response card
            html += '<div style="' + cardStyle + ' max-width:960px; margin-bottom:0;">';
            html += '<div style="' + sectionHeaderStyle + '">Response</div>';
            html += '<div style="padding:14px;">' +
                '<div style="' + labelStyle + '">Headers</div>' +
                '<pre style="' + preStyle + '">' + this.escapeHtml(this.formatJson(row.response_headers)) + '</pre>' +
                '<div style="' + labelStyle + '">Body</div>' +
                '<pre style="' + preStyle + ' margin-bottom:0;">' + this.escapeHtml(this.formatJson(row.response_body)) + '</pre>' +
                '</div></div>';
            html += '</div>';

            return html;
        },

        /**
         * @param {String|null} str
         * @return {String}
         */
        formatJson: function (str) {
            if (!str) {
                return '{}';
            }
            try {
                return JSON.stringify(JSON.parse(str), null, 2);
            } catch (e) {
                return String(str);
            }
        },

        /**
         * @param {*} text
         * @return {String}
         */
        escapeHtml: function (text) {
            return $('<div/>').text(text === null || text === undefined ? '' : String(text)).html();
        }
    });
});
