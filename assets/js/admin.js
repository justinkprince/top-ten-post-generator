/**
 * Admin JavaScript for Top Ten Post Generator
 */

(function($) {
    'use strict';
    
    var TTPG = {
        items: [],
        selectedItems: [],
        isLoading: false,
        
        init: function() {
            this.bindEvents();
        },
        
        bindEvents: function() {
            // Load items button
            $('#ttpg-load-items').on('click', this.loadItems.bind(this));
            
            // Select all checkbox
            $('#ttpg-select-all').on('change', this.toggleSelectAll.bind(this));
            
            // Generate selected button
            $('#ttpg-generate-selected').on('click', this.generateSelected.bind(this));
            
            // Item checkboxes (delegated event)
            $(document).on('change', '.ttpg-item-checkbox', this.updateSelectedItems.bind(this));
            
            // Generate single buttons (delegated event)
            $(document).on('click', '.ttpg-generate-single', this.generateSingle.bind(this));
        },
        
        loadItems: function() {
            if (this.isLoading) return;
            
            this.isLoading = true;
            this.showLoading(true);
            this.hideMessages();
            
            $.ajax({
                url: ttpg_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'ttpg_get_list_items',
                    post_id: ttpg_ajax.post_id,
                    nonce: ttpg_ajax.nonce
                },
                success: this.onItemsLoaded.bind(this),
                error: this.onLoadError.bind(this),
                complete: function() {
                    this.isLoading = false;
                    this.showLoading(false);
                }.bind(this)
            });
        },
        
        onItemsLoaded: function(response) {
            if (response.success && response.data.length > 0) {
                this.items = response.data;
                this.renderItems();
                this.showItemsContainer();
            } else {
                this.showNoItems();
            }
        },
        
        onLoadError: function(xhr, status, error) {
            this.showError(ttpg_ajax.strings.error);
            console.error('TTPG Load Error:', error);
        },
        
        renderItems: function() {
            var tbody = $('#ttpg-items-tbody');
            tbody.empty();
            
            $.each(this.items, function(index, item) {
                var row = this.createItemRow(item, index);
                tbody.append(row);
            }.bind(this));
        },
        
        createItemRow: function(item, index) {
            var truncatedContent = this.truncateContent(item.content, 100);
            
            var checkboxHtml = '';
            var actionHtml = '';
            
            if (item.is_generated) {
                checkboxHtml = '<input type="checkbox" disabled />';
                actionHtml = '<a href="' + this.escapeHtml(item.post_url) + '" class="button button-small" target="_blank">' +
                           ttpg_ajax.strings.view_post + '</a>' +
                           '<div style="color: #46b450; font-size: 11px; margin-top: 2px;">Generated</div>';
            } else {
                checkboxHtml = '<input type="checkbox" class="ttpg-item-checkbox" value="' + index + '" />';
                actionHtml = '<button type="button" class="button button-primary button-small ttpg-generate-single" data-index="' + index + '">' +
                           'Generate</button>' +
                           '<div class="ttpg-single-status" style="font-size: 11px; margin-top: 2px; min-height: 14px;"></div>';
            }
            
            var imageHtml = '';
            if (item.image_url) {
                imageHtml = '<img src="' + this.escapeHtml(item.image_url) + '" style="max-width: 60px; max-height: 60px; border-radius: 3px;" alt="' + this.escapeHtml(item.title) + '" />';
            } else {
                imageHtml = '<span class="dashicons dashicons-format-image" style="color: #ccc; font-size: 20px;"></span>';
            }
            
            var row = $('<tr data-index="' + index + '" data-item-key="' + this.escapeHtml(item.item_key) + '">' +
                '<td>' + checkboxHtml + '</td>' +
                '<td><strong>' + (index + 1) + '</strong></td>' +
                '<td>' + imageHtml + '</td>' +
                '<td><strong>' + this.escapeHtml(item.title) + '</strong></td>' +
                '<td>' +
                    '<div style="max-width: 300px; overflow: hidden;">' +
                        this.escapeHtml(truncatedContent) +
                        (item.content.length > 100 ? '<span style="color: #666;">...</span>' : '') +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<div class="ttpg-action-cell">' + actionHtml + '</div>' +
                '</td>' +
            '</tr>');
            
            return row;
        },
        
        escapeHtml: function(text) {
            if (!text) return '';
            return $('<div>').text(text).html();
        },
        
        truncateContent: function(content, maxLength) {
            if (!content) return '';
            
            // Strip HTML tags
            var plainText = $('<div>').html(content).text();
            
            if (plainText.length <= maxLength) {
                return plainText;
            }
            
            return plainText.substring(0, maxLength).trim();
        },
        
        toggleSelectAll: function() {
            var isChecked = $('#ttpg-select-all').is(':checked');
            var checkboxes = $('.ttpg-item-checkbox:not(:disabled)');
            
            checkboxes.prop('checked', isChecked);
            this.updateSelectedItems();
        },
        
        updateSelectedItems: function() {
            var selected = [];
            $('.ttpg-item-checkbox:checked').each(function() {
                selected.push(parseInt($(this).val()));
            });
            
            this.selectedItems = selected;
            this.updateSelectedCount();
            this.updateGenerateButton();
            this.updateSelectAllState();
        },
        
        updateSelectedCount: function() {
            var count = this.selectedItems.length;
            var text = count === 1 ? 
                count + ' item selected' : 
                count + ' items selected';
            $('#ttpg-selected-count').text(text);
        },
        
        updateGenerateButton: function() {
            var button = $('#ttpg-generate-selected');
            button.prop('disabled', this.selectedItems.length === 0);
        },
        
        updateSelectAllState: function() {
            var totalCheckboxes = $('.ttpg-item-checkbox:not(:disabled)').length;
            var checkedCheckboxes = $('.ttpg-item-checkbox:checked').length;
            var selectAllCheckbox = $('#ttpg-select-all');
            
            if (checkedCheckboxes === 0) {
                selectAllCheckbox.prop('checked', false).prop('indeterminate', false);
            } else if (checkedCheckboxes === totalCheckboxes) {
                selectAllCheckbox.prop('checked', true).prop('indeterminate', false);
            } else {
                selectAllCheckbox.prop('checked', false).prop('indeterminate', true);
            }
        },
        
        generateSelected: function() {
            if (this.selectedItems.length === 0) {
                alert(ttpg_ajax.strings.no_items_selected);
                return;
            }
            
            if (!confirm(ttpg_ajax.strings.confirm_generate)) {
                return;
            }
            
            this.hideMessages();
            this.setButtonState('#ttpg-generate-selected', 'generating');
            
            // Mark selected rows as generating
            $.each(this.selectedItems, function(index, itemIndex) {
                this.setRowState(itemIndex, 'generating');
            }.bind(this));
            
            $.ajax({
                url: ttpg_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'ttpg_generate_multiple_posts',
                    post_id: ttpg_ajax.post_id,
                    item_indices: this.selectedItems,
                    nonce: ttpg_ajax.nonce
                },
                success: this.onMultipleGenerated.bind(this),
                error: this.onGenerateError.bind(this),
                complete: function() {
                    this.setButtonState('#ttpg-generate-selected', 'normal');
                }.bind(this)
            });
        },
        
        generateSingle: function(e) {
            var button = $(e.target);
            var itemIndex = parseInt(button.data('index'));
            
            this.hideMessages();
            this.setButtonState(button, 'generating');
            this.setRowState(itemIndex, 'generating');
            
            $.ajax({
                url: ttpg_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'ttpg_generate_post',
                    post_id: ttpg_ajax.post_id,
                    item_index: itemIndex,
                    nonce: ttpg_ajax.nonce
                },
                success: function(response) {
                    this.onSingleGenerated(response, itemIndex, button);
                }.bind(this),
                error: function() {
                    this.onGenerateError(null, itemIndex, button);
                }.bind(this),
                complete: function() {
                    this.setButtonState(button, 'normal');
                }.bind(this)
            });
        },
        
        onSingleGenerated: function(response, itemIndex, button) {
            if (response.success) {
                this.markItemAsGenerated(itemIndex, response.data.post_url);
                this.setRowState(itemIndex, 'generated');
                this.showMessage('success', ttpg_ajax.strings.success);
            } else {
                this.setRowState(itemIndex, 'error');
                this.showMessage('error', response.data || ttpg_ajax.strings.error);
            }
        },
        
        onMultipleGenerated: function(response) {
            if (response.success) {
                var data = response.data;
                
                // Process successful generations
                if (data.results && data.results.length > 0) {
                    $.each(data.results, function(index, result) {
                        this.markItemAsGenerated(result.index, result.post_url);
                        this.setRowState(result.index, 'generated');
                    }.bind(this));
                    
                    var successCount = data.results.length;
                    var message = successCount === 1 ? 
                        '1 post generated successfully!' :
                        successCount + ' posts generated successfully!';
                    this.showMessage('success', message);
                }
                
                // Process errors
                if (data.errors && data.errors.length > 0) {
                    this.showMessage('warning', 'Some items had errors: ' + data.errors.join(' '));
                }
                
                // Update selection
                this.selectedItems = [];
                this.updateSelectedItems();
                
            } else {
                // Mark all selected items as error
                $.each(this.selectedItems, function(index, itemIndex) {
                    this.setRowState(itemIndex, 'error');
                }.bind(this));
                
                this.showMessage('error', response.data || ttpg_ajax.strings.error);
            }
        },
        
        onGenerateError: function(xhr, itemIndex, button) {
            if (typeof itemIndex === 'number') {
                this.setRowState(itemIndex, 'error');
            } else {
                // Multiple generation error
                $.each(this.selectedItems, function(index, itemIndex) {
                    this.setRowState(itemIndex, 'error');
                }.bind(this));
            }
            
            this.showMessage('error', ttpg_ajax.strings.error);
        },
        
        markItemAsGenerated: function(itemIndex, postUrl) {
            var row = $('tr[data-index="' + itemIndex + '"]');
            var actionCell = row.find('.ttpg-action-cell');
            
            // Replace button with link
            var link = '<a href="' + postUrl + '" class="button button-small" target="_blank">' +
                      ttpg_ajax.strings.view_post + '</a>' +
                      '<div style="color: #46b450; font-size: 11px; margin-top: 2px;">Generated</div>';
            
            actionCell.html(link);
            
            // Disable checkbox
            row.find('.ttpg-item-checkbox').prop('disabled', true).prop('checked', false);
            
            // Update item data
            if (this.items[itemIndex]) {
                this.items[itemIndex].is_generated = true;
                this.items[itemIndex].post_url = postUrl;
            }
        },
        
        setRowState: function(itemIndex, state) {
            var row = $('tr[data-index="' + itemIndex + '"]');
            row.removeClass('ttpg-generating ttpg-generated ttpg-error');
            
            if (state !== 'normal') {
                row.addClass('ttpg-' + state);
            }
        },
        
        setButtonState: function(button, state) {
            button = $(button);
            button.removeClass('ttpg-generating');
            
            if (state === 'generating') {
                button.addClass('ttpg-generating').prop('disabled', true);
                if (button.attr('id') === 'ttpg-generate-selected') {
                    button.text('Generating...');
                }
            } else {
                button.prop('disabled', false);
                if (button.attr('id') === 'ttpg-generate-selected') {
                    button.text('Generate Selected Posts');
                }
            }
        },
        
        showItemsContainer: function() {
            $('#ttpg-initial-actions').hide();
            $('#ttpg-items-container').show();
            $('#ttpg-no-items').hide();
            $('#ttpg-error').hide();
        },
        
        showNoItems: function() {
            $('#ttpg-initial-actions').hide();
            $('#ttpg-items-container').hide();
            $('#ttpg-no-items').show();
            $('#ttpg-error').hide();
        },
        
        showError: function(message) {
            $('#ttpg-error-message').text(message);
            $('#ttpg-initial-actions').hide();
            $('#ttpg-items-container').hide();
            $('#ttpg-no-items').hide();
            $('#ttpg-error').show();
        },
        
        showLoading: function(show) {
            if (show) {
                $('#ttpg-loading').show();
                $('#ttpg-load-items').prop('disabled', true);
            } else {
                $('#ttpg-loading').hide();
                $('#ttpg-load-items').prop('disabled', false);
            }
        },
        
        showMessage: function(type, message) {
            var classes = {
                'success': 'notice notice-success',
                'error': 'notice notice-error',
                'warning': 'notice notice-warning',
                'info': 'notice notice-info'
            };
            
            var messageHtml = '<div class="' + classes[type] + ' inline"><p>' + message + '</p></div>';
            $('#ttpg-messages').html(messageHtml);
            
            // Auto-hide success messages after 5 seconds
            if (type === 'success') {
                setTimeout(function() {
                    $('#ttpg-messages').fadeOut();
                }, 5000);
            }
        },
        
        hideMessages: function() {
            $('#ttpg-messages').empty();
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        // Only initialize if we're on a post edit page and the container exists
        if ($('#ttpg-container').length > 0) {
            TTPG.init();
        }
    });
    
})(jQuery);
