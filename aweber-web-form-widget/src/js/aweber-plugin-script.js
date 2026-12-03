// Shared row-action icons for the Forms/Landing Pages tables, matching AWeber's
// own product tables (icon + label actions, small preview icon next to the name)
// instead of a column of solid/outline text buttons.
var AWEBER_ICON_REFRESH = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>';
var AWEBER_ICON_LINK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 7h3a5 5 0 0 1 5 5 5 5 0 0 1-5 5h-3"></path><path d="M9 17H6a5 5 0 0 1-5-5 5 5 0 0 1 5-5h3"></path><line x1="8" y1="12" x2="16" y2="12"></line></svg>';
// Same two hook shapes as AWEBER_ICON_LINK, just disconnected (no middle bar)
// plus a break slash - reads as "this link, broken" rather than a generic X.
var AWEBER_ICON_UNLINK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 7h3a5 5 0 0 1 5 5 5 5 0 0 1-5 5h-1"></path><path d="M9 17H6a5 5 0 0 1-5-5 5 5 0 0 1 5-5h1"></path><line x1="4" y1="4" x2="20" y2="20"></line></svg>';
var AWEBER_ICON_COPY = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="4" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path></svg>';
var AWEBER_ICON_CHECK = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
var AWEBER_ICON_EDIT = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>';

// "Edit in AWeber" link, wrapped in the account's list-switch redirect (same
// pattern as the Create buttons) so opening it first makes sure the right
// list is active in AWeber before landing on the editor.
function aweberEditInAweberLink(editorBasePath, itemId) {
	var list_id = jQuery('.AWeberWebformPluginWidgetOptions-list').val();
	var destination = 'https://www.aweber.com' + editorBasePath + itemId;
	var url = destination;
	if (list_id && list_id !== 'FALSE') {
		url = 'https://www.aweber.com/users/lists/change/' + list_id + '?landing_page=' + encodeURIComponent(destination);
	}
	return '<a target="_blank" class="aweber-icon-only-btn aweber-icon-only-btn-primary" href="' + url + '" title="Edit in AWeber">' + AWEBER_ICON_EDIT + '</a>';
}

// Landing Pages "Sync Status" cell - one column instead of two raw dates the
// user had to compare themselves. Up to date needs no timestamp at all; the
// "how long ago" only earns its place once there's actually a gap to explain.
function aweberSyncStatusCell(status, synced_ago, tooltip) {
	var title_attr = tooltip ? ' title="' + tooltip.replace(/"/g, '&quot;') + '"' : '';
	if (status == 'stale') {
		return '<span class="aweber-sync-stale"' + title_attr + '>Update available</span>' +
			'<span class="aweber-sync-meta"' + title_attr + '>Last synced ' + synced_ago + ' &middot; <button type="button" class="aweber-inline-link-btn aweber-resync" title="Resync">' + AWEBER_ICON_REFRESH + ' Resync now</button></span>';
	}
	if (status == 'up_to_date') {
		return '<span class="aweber-sync-ok"' + title_attr + '>Up to date</span>';
	}
	if (status == 'unpublished') {
		// Was linked, but the AWeber side has since been taken down - nothing
		// left to sync, so no Resync trigger here (it would just fail).
		return '<span class="aweber-sync-unpublished"' + title_attr + '>Unpublished in AWeber</span>';
	}
	return '-';
}

// Shown in the Sync Status cell when a resync fails, so the error lands next
// to the button that triggered it instead of overwriting the row's action
// icons - and "Try again" reuses the same .aweber-resync click handler.
function aweberSyncErrorCell(message) {
	return '<span class="aweber-sync-error">' + message + '</span>' +
		'<span class="aweber-sync-meta"><button type="button" class="aweber-inline-link-btn aweber-resync" title="Resync">' + AWEBER_ICON_REFRESH + ' Try again</button></span>';
}

jQuery(document).ready(function(){
	// Trigger fetching the AWeber lists, only if the lists dropdown exists.
	if (jQuery('.AWeberWebformPluginWidgetOptions-list').length > 0) {
		// Load the AWeber lists from the Backend.
		getAweberLists();
	}

	// Javascript to Remove the hide button in the Block-Based Widget section
	setTimeout(function() {
		let div = jQuery('input[name="widget-id"][value="'+ php_vars.aweber_widget_id +'"]').parent();
		if (div.find('.aweber-legacy-message').length > 0) {
			div.find('.button').hide();
		}
	}, 3000);
});

function handleAPIError(response, selector) {
	if ('error_code' in response) {
		jQuery('.aweber-forms-error-message').find('p').html(response.message);
		jQuery('.aweber-forms-error-message').removeClass('aweber-hide');
		jQuery('.aweber-body').remove();
		// if error is because of the OAuth token.
		if (response.error_code == '401') {
			// Remove the Forms Sub menu.
			jQuery('#toplevel_page_aweber .wp-submenu > li :contains(Form)').parent().remove();
			jQuery('#toplevel_page_aweber .wp-submenu > li :contains(Landing)').parent().remove();

			// After 5 seconds the user will be redirected to the Settins page.
			setTimeout(function(){
				window.location.href = response.redirect;
			}, 5000);
		}
	} else {
		jQuery(selector).html('<p>' + response.message + '</p>');
	}
}

function getAweberLists() {
	let data = {action: "get_aweber_lists", nonce: php_vars.aweber_nonce.get_aweber_lists};
	jQuery.getJSON(ajaxurl, data, function(response){
		if (response.status == 'error') {
			handleAPIError(response);
			return;
		}
		let lists = response.lists;
		let options = '<option value="FALSE">Select a list</option>';
		for (let i=0; i<lists.length; i++) {
			options += '<option value="' + lists[i].list_id+ '">' + lists[i].list_name+ '</option>';
		}
		// Append the options to the list dropdown.
		jQuery('.AWeberWebformPluginWidgetOptions-list').html(options);
		// select the previous selected list-id.
		jQuery('.AWeberWebformPluginWidgetOptions-list').each(function(key, value) {
			let list_id = jQuery(this).attr('data-selected');
			if (list_id != '') {
				jQuery(this).val(list_id);
			}
		});
		// Trigger the dropdown to do ajax call.
		if(jQuery('.AWeberWebformPluginWidgetOptions-list').length) {
			jQuery('.AWeberWebformPluginWidgetOptions-list').change();
		}
	});
}

// Scripts Used in the Forms Page.
jQuery(document).on('change', '.AWeberWebformPluginWidgetOptions-list', function(){
	var record_type = jQuery(this).attr('data-type');
	var selector = '.signup-webform-list';
	var action = 'get_signup_webforms';
  var nonce = php_vars.aweber_nonce.get_signup_webforms;
	var message = 'Please wait while the Sign Up Forms for your list are retrieved.';
	var empty_message = 'You do not have any Sign Up Forms for the selected list.';
	if (record_type == 'landing_pages') {
		action  = 'get_landing_pages';
    nonce = php_vars.aweber_nonce.get_landing_pages;
		selector = '.landing-pages-list';
		message = 'Please wait while the landing pages for your list are retrieved.';
		empty_message = 'You do not have any landing pages for the selected list.';
	}

	var list_id = jQuery(this).val();
	if (list_id == null || list_id == 'FALSE') {
		jQuery(selector).html('<p>' + empty_message + '</p>');
		return false;
	}

	var data = {
		'action': action,
		'type'	: record_type,
		'list_id': list_id,
    'nonce' : nonce
	};

	jQuery(selector).html('<p>' + message + '</p>');

	// since 2.8 ajaxurl is always defined in the admin header and points to admin-ajax.php
	jQuery.getJSON(ajaxurl, data, function(response){
		if (response.status == 'error') {
			handleAPIError(response, selector);
			return;
		}

		var web_forms = '<div class="table-scroll">';
		if (record_type == 'sigup-form') {
			web_forms += '<table class="aweber-forms-table">\
					<thead>\
					 	<tr>\
					    	<th>Name</th>\
					    	<th>Shortcode</th>\
					    	<th>Tags</th>\
					    	<th>Displays</th>\
					    	<th>Submissions</th>\
					    	<th>Conversion Rate</th>\
					    	<th>Location</th>\
					    	<th>Action</th>\
					 	</tr>\
					</thead>\
					<tbody>';
			jQuery.each(response.data, function(key, value) {
				// An unpublished form has no form script, so it has no shortcode to copy.
				var shortcode_cell = '<div class="aweber-shortcode-cell"><code class="aweber-shortcode-text">' + value.shortcode + '</code><button type="button" class="aweber-copy-shortcode-btn" title="Copy shortcode">' + AWEBER_ICON_COPY + '</button></div>';
				if (value.is_active === false) {
					shortcode_cell = '<span class="aweber-form-not-active">Not active</span>';
				}
				web_forms += '<tr>\
			   		<td><a target="_blank" class="aweber-row-title" href="'+value.preview_form+'" title="Preview">' + value.name + '</a></td>\
			   		<td>' + shortcode_cell + '</td>\
			   		<td>' + (value.tags || '-') + '</td>\
			   		<td>' + value.displays + '</td>\
			   		<td>' + value.submissions + '</td>\
			   		<td>' + value.conversion_rate + '</td>\
			   		<td>' + (value.location != '[]' ? "<a href='javascript:void(0)' data-form-name='" + value.name + "' data-locations='"+value.location+"' class='view-all-locations'>View all</a>" : 'None Found') +'</td>\
					<td class="aw-btn-group">' + aweberEditInAweberLink('/users/forms/editor/', value.id) + '</td>\
				</tr>';
			});
			web_forms += '</tbody></table>';
		} else if (record_type == 'landing_pages') {
			web_forms += '<table id="landing-pages" class="aweber-forms-table">\
					<thead>\
					 	<tr>\
					    	<th>AWeber Page</th>\
					    	<th>WordPress Page</th>\
					    	<th>Sync Status</th>\
					    	<th>Action</th>\
					 	</tr>\
					</thead>\
					<tbody>';
			jQuery.each(response.data, function(key, value) {
				link_btn = '';
				unlink_btn = '';
				if (value.post_id == 0) {
					link_btn = '<button class="aweber-icon-only-btn aweber-icon-only-btn-primary aweber-link" title="Link to WordPress">' + AWEBER_ICON_LINK + '</button>';
				} else {
					unlink_btn = '<button class="aweber-icon-only-btn aweber-icon-only-btn-danger aweber-unlink" title="Remove link">' + AWEBER_ICON_UNLINK + '</button>';
				}
				page_cell = value.page_title;
				if (value.page_title != '-') {
					page_cell = '<a target="_blank" href="'+value.page_link+'" title="'+value.page_path+'">' + value.page_title + '</a>';
				}
				sync_cell = aweberSyncStatusCell(value.sync_status, value.synced_ago, value.sync_tooltip);
				web_forms += '<tr data-post_id="' + value.post_id + '" data-landing_page_id="' + value.id + '">\
			   		<td>' + (value.preview ? '<a target="_blank" class="aweber-row-title" href="'+value.preview+'" title="Preview">' + value.name + '</a>' : '<span class="aweber-row-title">' + value.name + '</span>') + '</td>\
			   		<td>' + page_cell + '</td>\
					<td>' + sync_cell + '</td>\
					<td class="aw-btn-group">' + aweberEditInAweberLink('/users/pages/editor/', value.id) + link_btn + unlink_btn + '</td>\
				</tr>';
			});
			web_forms += '</tbody></table>';
		}
		web_forms += '</div>';
		jQuery(selector).html(web_forms);
	}).fail(function(data) {
		console.error('AWeber request failed', data.status, data.responseText);
		var error_message = 'An unexpected error occurred. Please check your internet connection and try again.';
		if (data.status) {
			error_message = 'An unexpected error occurred (HTTP ' + data.status + '). Please try again. ' +
				'If the problem continues, contact help@aweber.com.';
		}
		jQuery(selector).empty().append(jQuery('<p>').text(error_message));
	});
});

// Keep the "Create" button in sync with whichever list is currently selected, so
// clicking it switches the account's active list before landing on the new-form/
// new-page screen - otherwise it'd create the item against whatever list AWeber
// last had active, not the one the user is looking at here.
jQuery(document).on('change', '.AWeberWebformPluginWidgetOptions-list', function(){
	var list_id = jQuery(this).val();
	var $createLink = jQuery('.aweber-create-link');
	var destination = $createLink.attr('data-create-destination');

	if (list_id && list_id !== 'FALSE') {
		$createLink.attr('href', 'https://www.aweber.com/users/lists/change/' + list_id + '?landing_page=' + encodeURIComponent(destination));
	} else {
		$createLink.attr('href', destination);
	}
});

function populate_pages() {
	jQuery.getJSON(ajaxurl, {'action': 'get_wordpress_pages', 'nonce': php_vars.aweber_nonce.get_wordpress_pages}, function(response){
		pages = '';
		jQuery.each(response.pages, function(key, value) {
			link_btn = 'Already Linked';
			if (value.linked == '0') {
				link_btn = '<button data-post_id="'+value.post_id+'" \
								class="aweber-btn aweber-btn-outline-success aweber-link-page">Link this page</button>';
			}

			pages += '<tr>\
		   		<td>' + value.name + '</td>\
		   		<td>' + value.path +'</td>\
				<td class="aw-btn-group">' + link_btn + '</td>\
			</tr>';
		});
		if (response.pages.length == 0) {
			pages = '<tr><td colspan="3">No Wordpress pages found.</td></tr>';
		}
		jQuery('#show-wordpress-pages .aweber-forms-table').find('tbody').html(pages);
	});
}

jQuery(document).on('click', '.aweber-link', function() {
	jQuery('#show-wordpress-pages').show();
	let landing_page_id = jQuery(this).parents('tr').attr('data-landing_page_id');
	let $td = jQuery(this).parent();
	let $tr = jQuery(this).parents('tr');

	jQuery('.aweber-create-page').removeAttr('disabled');
	jQuery('.aweber-create-page').text('Create New Page and Link');
	jQuery('.aweber-form-text').val('');

	jQuery('#landing_page_id').val(landing_page_id);
	jQuery('#landing_page_id').attr('data-tr', $tr.index());

	pages = '<tr><td colspan="3">Fetching wordpress pages...</td></tr>';
	jQuery('#show-wordpress-pages .aweber-forms-table').find('tbody').html(pages);

	populate_pages();

	jQuery(document).off('click', '.aweber-link-page');
	jQuery(document).on('click', '.aweber-link-page', function() {
		let post_id = jQuery(this).attr('data-post_id');
		let $this = jQuery(this).parent();
		let $btn = jQuery(this);

		jQuery.ajax({
			type: "POST",
			url: ajaxurl,
			dataType: 'json',
			data: {
				'action': 'aweber_link_page',
				'post_id': post_id,
				'landing_page_id': landing_page_id,
        'nonce': php_vars.aweber_nonce.aweber_link_page
			},
			beforeSend: function() {
				$btn.text('Linking...');
				$btn.attr('disabled', 'disabled');
			},
			success: function(data){
				if (data.status == 'success') {
					jQuery('#show-wordpress-pages').hide();

					link_btn = aweberEditInAweberLink('/users/pages/editor/', landing_page_id) + '<button class="aweber-icon-only-btn aweber-icon-only-btn-danger aweber-unlink" title="Remove link">' + AWEBER_ICON_UNLINK + '</button>';
					$td.html(link_btn);
					page_cell = '<a target="_blank" href="'+data.page.page_link+'" title="'+data.page.page_path+'">' + data.page.page_title + '</a>';

					$tr.find("td:eq(1)").html(page_cell);
					$tr.find("td:eq(2)").html(aweberSyncStatusCell('up_to_date', ''));
					$tr.attr('data-post_id', data.page.post_id);
				} else {
					$td.html(data.message);
				}
			},
			error: function(XMLHttpRequest, textStatus, errorThrown) {
				$td.html("An unexpected error occured. Please check your internet connection and try again");
			}
		});
	});
});

jQuery(document).on('click', '.aweber-unlink', function() {
	let $td = jQuery(this).parent();
	let $tr = jQuery(this).parents('tr');
	let $btn = jQuery(this);

	let landing_page_id = $tr.attr('data-landing_page_id');
	let post_id = $tr.attr('data-post_id');

	jQuery.ajax({
		type: "POST",
		url: ajaxurl,
		dataType: 'json',
		data: {
			'action': 'aweber_unlink_page',
			'post_id': post_id,
			'landing_page_id': landing_page_id,
      'nonce': php_vars.aweber_nonce.aweber_unlink_page
		},
		beforeSend: function() {
			$btn.attr('disabled', 'disabled');
		},
 		success: function(data){
			if (!data || data.status !== 'success') {
				$btn.removeAttr('disabled');
				$tr.find("td:eq(3)").append(jQuery('<p class="aweber-error-message">').text(
					(data && data.message) || 'The landing page could not be unlinked. Please try again.'));
				return;
			}
			link_btn = aweberEditInAweberLink('/users/pages/editor/', landing_page_id) + '<button class="aweber-icon-only-btn aweber-icon-only-btn-primary aweber-link" title="Link to WordPress">' + AWEBER_ICON_LINK + '</button>';
			$td.html(link_btn);
			$tr.find("td:eq(1)").html('-');
			$tr.find("td:eq(2)").html(aweberSyncStatusCell('unlinked', ''));
			$tr.attr('data-post_id', 0);
		},
		error: function(XMLHttpRequest, textStatus, errorThrown) {
			$tr.find("td:eq(3)").html("An unexpected error occured. Please check your\
			 		internet connection and try again");
		}
	});
});

jQuery(document).on('click', '.aweber-resync', function() {
	let $tr = jQuery(this).parents('tr');
	let $btn = jQuery(this);

	let landing_page_id = $tr.attr('data-landing_page_id');
	let post_id = $tr.attr('data-post_id');

	jQuery.ajax({
		type: "POST",
		url: ajaxurl,
		dataType: 'json',
		data: {
			'action': 'aweber_link_page',
			'post_id': post_id,
			'landing_page_id': landing_page_id,
      'nonce': php_vars.aweber_nonce.aweber_link_page
		},
		beforeSend: function() {
			$btn.attr('disabled', 'disabled');
		},
		success: function(data){
			// Account-level errors (e.g. 401) get the same full-banner
			// treatment the Forms screens already use; a page-level sync
			// failure (status=='error' with no error_code) stays inline.
			if (data.status == 'error' && 'error_code' in data) {
				handleAPIError(data, $tr.find("td:eq(5)"));
				return;
			}
			if (data.status == 'success') {
				// Replaces the whole cell, including this button - once synced,
				// there's nothing to resync, so the trigger goes away with it.
				$tr.find("td:eq(2)").html(aweberSyncStatusCell('up_to_date', ''));
			} else {
				$tr.find("td:eq(2)").html(aweberSyncErrorCell(data.message));
			}
		},
		error: function(XMLHttpRequest, textStatus, errorThrown) {
			$tr.find("td:eq(2)").html(aweberSyncErrorCell("An unexpected error occured. Please check your internet connection and try again."));
		}
	});
});

jQuery(document).on('keyup', '.aweber-form-text', function (e) {
	if (e.keyCode === 13) {
		jQuery('.aweber-create-page').click();
	}
});

// Auto-popoulate the Page Path field
// Cast to lowercase and replace spaces w/ dashes
jQuery(document).on('keyup', '.aweber-page-name', function (e) {
	let page_name = jQuery('.aweber-page-name').val();
	let page_path = page_name.toLowerCase().replace(/ /g, '-');
	jQuery('.aweber-page-path').val(page_path);
});

jQuery(document).on('click', '.aweber-create-page', function() {
	let page_name = jQuery('.aweber-page-name').val();
	let page_path = jQuery('.aweber-page-path').val();
	let $btn = jQuery(this);

	if (page_name.trim().length == 0) {
		jQuery('.aweber-page-name').css({'border': '1px solid rgb(228, 29, 29)'});
		return false;
	} else {
		jQuery('.aweber-page-name').removeAttr('style');
	}

	if (page_path.trim().length == 0) {
		jQuery('.aweber-page-path').css({'border': '1px solid rgb(228, 29, 29)'});
		return false;
	} else {
		jQuery('.aweber-page-path').removeAttr('style');
	}

	data = {
		'action': 'aweber_create_page',
		'landing_page_id': jQuery('#landing_page_id').val(),
		'page_name': page_name,
		'page_path': page_path,
    'nonce': php_vars.aweber_nonce.aweber_create_page
	};
	jQuery.ajax({
		type: "POST",
		url: ajaxurl,
		dataType: 'json',
		data: data,
		beforeSend: function() {
			$btn.text('Creating page and linking...');
			$btn.attr('disabled', 'disabled');
		},
		success: function(data){
			if (data.status == 'success') {
				jQuery('#show-wordpress-pages').hide();
				let tr_count = jQuery('#landing_page_id').attr('data-tr');
				$tr = jQuery('#landing-pages tbody tr').eq(tr_count);

				link_btn = aweberEditInAweberLink('/users/pages/editor/', jQuery('#landing_page_id').val()) + '<button class="aweber-icon-only-btn aweber-icon-only-btn-danger aweber-unlink" title="Remove link">' + AWEBER_ICON_UNLINK + '</button>';
				page_cell = '<a target="_blank" href="'+data.page.page_link+'" title="'+data.page.page_path+'">' + data.page.page_title + '</a>';
				$tr.find("td:eq(3)").html(link_btn);
				$tr.find("td:eq(1)").html(page_cell);
				$tr.find("td:eq(2)").html(aweberSyncStatusCell('up_to_date', ''));
				$tr.attr('data-post_id', data.page.post_id);
			} else {
				jQuery('<p>'+data.message+'</p>').insertAfter('#wordpress-create-page');
			}

			$btn.removeAttr('disabled');
			$btn.text('Create New Page and Link');
		},
		error: function(XMLHttpRequest, textStatus, errorThrown) {
			jQuery('<p>An unexpected error occured. Please check your\
			 		internet connection and try again</p>').insertAfter('#wordpress-create-page');

			$btn.removeAttr('disabled');
			$btn.text('Create New Page and Link');
		}
	});
});

jQuery(document).on('click', '.view-all-locations', function() {
	jQuery('#show-form-locations').show();

	var location = JSON.parse(jQuery(this).attr('data-locations'));
	var locations = '<p><b>Name:</b> '+jQuery(this).attr('data-form-name') +'</p>';
	locations += '<table class="aweber-forms-table">\
					<thead>\
					 	<tr>\
					    	<th>Type</th>\
					    	<th>Title</th>\
					 	</tr>\
					</thead>\
					<tbody>';
				jQuery.each(location, function(key, value) {
					if (typeof value.type !== 'undefined') {
						title_cell = value.title;
						if (value.link) {
							title_cell = '<a href="' + value.link + '" target="_blank" title="' + value.link + '">' + value.title + '</a>';
						}
						locations += '<tr><td><b>' + value.type + '</b></td>\
							<td>' + title_cell + '</td>\
						</tr>';
					}
				});
	locations += '</tbody></table>';
	jQuery('#show-form-locations').find('.aweber-modal-body').html(locations);
});

jQuery(document).on('click', '.aweber-dismiss-modal', function() {
	jQuery('.aweber-modal').hide();
});

jQuery(document).on('click', '.aweber-copy-shortcode-btn', function() {
	var $btn = jQuery(this);
	var text = $btn.siblings('.aweber-shortcode-text').text();

	var showCopied = function() {
		if ($btn.hasClass('aweber-copy-shortcode-btn-copied')) {
			return;
		}
		var original = $btn.html();
		$btn.html(AWEBER_ICON_CHECK).addClass('aweber-copy-shortcode-btn-copied').attr('title', 'Copied!');
		setTimeout(function() {
			$btn.html(original).removeClass('aweber-copy-shortcode-btn-copied').attr('title', 'Copy shortcode');
		}, 1500);
	};

	// navigator.clipboard only exists in secure contexts (HTTPS or localhost).
	if (navigator.clipboard && navigator.clipboard.writeText) {
		navigator.clipboard.writeText(text).then(showCopied, function() {
			aweberLegacyCopy(text) ? showCopied() : aweberManualCopy($btn);
		});
	} else if (aweberLegacyCopy(text)) {
		showCopied();
	} else {
		aweberManualCopy($btn);
	}
});

function aweberLegacyCopy(text) {
	var $temp = jQuery('<textarea readonly>').val(text).css({position: 'fixed', top: 0, left: 0, opacity: 0});
	jQuery('body').append($temp);
	$temp[0].select();
	var copied = false;
	try {
		copied = document.execCommand('copy');
	} catch (e) {
		copied = false;
	}
	$temp.remove();
	return copied;
}

function aweberManualCopy($btn) {
	var $code = $btn.siblings('.aweber-shortcode-text');
	var range = document.createRange();
	range.selectNodeContents($code[0]);
	var selection = window.getSelection();
	selection.removeAllRanges();
	selection.addRange(range);
	$btn.attr('title', 'Press Ctrl+C (or Cmd+C) to copy');
}

// Scripts used in the Settings page:
jQuery(document).on('click', '.aweber-remove-connection-link', function(){
	jQuery('#show-remove-connection').show();
});

// Analytics tracking toggle - saved via its own AJAX call (not the page's
// options.php form) so the button can show a real saving/saved state, and
// only enables once the switch actually differs from what's saved.
jQuery(document).on('change', '#aweber-universal-script-tracking-checkbox', function() {
	var $checkbox = jQuery(this);
	var $btn = jQuery('#aweber-universal-script-save-button');
	var savedOn = $checkbox.attr('data-saved-value') === 'ON';
	var isDirty = $checkbox.is(':checked') !== savedOn;
	$btn.prop('disabled', !isDirty).text('Save changes');
});

jQuery(document).on('click', '#aweber-universal-script-save-button', function() {
	var $btn = jQuery(this);
	var $checkbox = jQuery('#aweber-universal-script-tracking-checkbox');
	var enabled = $checkbox.is(':checked') ? 'ON' : 'OFF';

	$btn.prop('disabled', true).text('Saving...');

	// A local request can resolve in a handful of ms - too fast to actually
	// see "Saving..." render. Pad out to a minimum visible duration so the
	// state is always perceptible, not just theoretically correct.
	var MIN_SAVING_MS = 500;
	var requestStarted = Date.now();

	jQuery.ajax({
		type: 'POST',
		url: ajaxurl,
		dataType: 'json',
		data: {
			action: 'aweber_save_analytics_tracking',
			enabled: enabled,
			nonce: php_vars.aweber_nonce.aweber_save_analytics_tracking
		}
	}).done(function(data) {
		var remaining = MIN_SAVING_MS - (Date.now() - requestStarted);

		setTimeout(function() {
			if (data && data.status === 'success') {
				// Stays on "Saved" (disabled) until the checkbox actually
				// changes again - the change handler above already resets
				// the label once there's something new to save, so reverting
				// it here too on a timer would just be a second, redundant
				// transition back to a state that still can't be clicked.
				$checkbox.attr('data-saved-value', data.enabled);
				var current = $checkbox.is(':checked') ? 'ON' : 'OFF';
				if (current === data.enabled) {
					$btn.prop('disabled', true).text('Saved');
				} else {
					// The checkbox changed while the save was in flight.
					$btn.prop('disabled', false).text('Save changes');
				}
			} else {
				$btn.prop('disabled', false).text('Save changes');
				attachErrorMessage('#aweber-universal-script-save-button', 'Could not save. Please try again.');
			}
		}, Math.max(0, remaining));
	}).fail(function() {
		$btn.prop('disabled', false).text('Save changes');
		attachErrorMessage('#aweber-universal-script-save-button', 'Could not save. Please try again.');
	});
});

jQuery(document).on('change', '#aweber-create-subscriber-comment-checkbox', function() {
	jQuery('.no-list-selected').addClass('aweber-hide');

    if (jQuery(this).is(':checked')) {
        jQuery('#aweber-settings-hidden-comment-checkbox-value').val('ON');
        jQuery('#aweber-create-subscriber-comment-config').show();
    } else {
        jQuery('#aweber-settings-hidden-comment-checkbox-value').val('OFF');
        jQuery('#aweber-create-subscriber-comment-config').hide();
    }
});

jQuery(document).on('change', '#aweber-create-subscriber-registration-checkbox', function() {
	jQuery('.no-list-selected').addClass('aweber-hide');

    if (jQuery(this).is(':checked')) {
        jQuery('#aweber-settings-hidden-registration-checkbox-value').val('ON');
        jQuery('#aweber-create-subscriber-registration-config').show();
    } else {
        jQuery('#aweber-settings-hidden-registration-checkbox-value').val('OFF');
        jQuery('#aweber-create-subscriber-registration-config').hide();
    }
});

function attachErrorMessage(to, message) {
    if (jQuery(to).next('.aweber-error-message').length == 0) {
        jQuery('<span class="aweber-error-message">' + message + '</span>').insertAfter(to);

        setTimeout(function() {
            jQuery(to).next('.aweber-error-message').remove();
        }, 5000);
    }
}
jQuery(document).on('submit', '.aweber-advance-option-form', function(){
    if(jQuery('#show-remove-connection').is(':visible')) {
    	// Remove the connection.
    	return true;
    }

    // The disconnect hidden field renders unconditionally once connected (it
    // only needs a value when the Remove button above actually submits it).
    // Any other submit on this form - like the tracking toggle's Save button
    // below - would otherwise carry that same "TRUE" through and accidentally
    // disconnect the account as a side effect.
    if (jQuery('#aweber-settings-hidden-value').length) {
        jQuery('#aweber-settings-hidden-value').val('');
    }

    // Settings only has the paste-code connect form left on it now (Subscribers
    // moved to its own page with its own submit handler).
    if (jQuery('[name="aweber_webform_oauth_id"][type="text"]').length) {
        if (jQuery('#aweber-settings-hidden-value').length == 0) {
            if (jQuery.trim(jQuery('[name="aweber_webform_oauth_id"][type="text"]').val()) == '') {
                jQuery('[name="aweber_webform_oauth_id"][type="text"]').next('.aweber-error-message').remove();
                attachErrorMessage('[name="aweber_webform_oauth_id"][type="text"]', 'Please enter the authorization code');
                return false;
            }
        }
    }
});

// Subscribers page - sync each card's checkbox/list/label/tags into their hidden
// fields before submit, same validation the old combined Settings form used to do.
jQuery(document).on('submit', '.aweber-subscribers-form', function(){
    var comment_list = jQuery('.AWeberWebformPluginWidgetOptions-comment-list').val();
    var register_list = jQuery('.AWeberWebformPluginWidgetOptions-register-list').val();

    if (jQuery('#aweber-create-subscriber-comment-checkbox').is(':checked')) {
        if (comment_list == 'FALSE' || typeof comment_list === 'undefined') {
            attachErrorMessage('.AWeberWebformPluginWidgetOptions-comment-list', 'Please select the subscriber list.');
            return false;
        }

        if (jQuery('#aweber-comment-subscriber-input').val().trim().length < 7) {
            attachErrorMessage('#aweber-comment-subscriber-input', 'The subscriber label was too short. Please make sure it is at least 7 characters.');
            return false;
        }

        jQuery('#aweber-settings-hidden-comment-subscriber-listid').val(comment_list);
        jQuery('#aweber-settings-hidden-comment-tags').val(jQuery('#aweber-comment-subscriber-tags-input').val());
        jQuery('#aweber-settings-hidden-comment-text-value').val(jQuery('#aweber-comment-subscriber-input').val());
    } else {
        jQuery('#aweber-settings-hidden-comment-subscriber-listid').val('FALSE');
        jQuery('#aweber-settings-hidden-comment-tags').val('');
        jQuery('#aweber-settings-hidden-comment-text-value').val('');
    }

    if (jQuery('#aweber-create-subscriber-registration-checkbox').is(':checked')) {
        if (register_list == 'FALSE' || typeof register_list === 'undefined') {
            attachErrorMessage('.AWeberWebformPluginWidgetOptions-register-list', 'Please select the subscriber list.');
            return false;
        }

        if (jQuery('#aweber-register-subscriber-input').val().trim().length < 7) {
            attachErrorMessage('#aweber-register-subscriber-input', 'The subscriber label was too short. Please make sure it is at least 7 characters.');
            return false;
        }

        jQuery('#aweber-settings-hidden-register-subscriber-listid').val(register_list);
        jQuery('#aweber-settings-hidden-register-tags').val(jQuery('#aweber-register-subscriber-tags-input').val());
        jQuery('#aweber-settings-hidden-register-text-value').val(jQuery('#aweber-register-subscriber-input').val());
    } else {
        jQuery('#aweber-settings-hidden-register-subscriber-listid').val('FALSE');
        jQuery('#aweber-settings-hidden-register-tags').val('');
        jQuery('#aweber-settings-hidden-register-text-value').val('');
    }
});

// Scripts used in the System info section.
jQuery(document).on('click', '#aweber-webform-reload-cache', function(){
	jQuery('.plugin-message').html('');

	var $btn = jQuery(this);
	var widget_name = $btn.attr('data-widget-name');
	var data = {
		'action': 'reload_aweber_cache',
    'nonce': php_vars.aweber_nonce.reload_aweber_cache,
	};
	data[widget_name] = '';

	$btn.html('Reloading');
	$btn.attr('disabled', 'disabled');

	jQuery.getJSON(ajaxurl, data, function(response){
		$btn.removeAttr('disabled');
		$btn.html('Reload cache');

		if (response.status == 'success') {
			jQuery('.aweber-alert-positive').find('p').html(response.message);
			jQuery('.aweber-alert-positive').removeClass('aweber-hide');
		} else {
			jQuery('.aweber-alert-negative').find('p').html(response.message);
			jQuery('.aweber-alert-negative').removeClass('aweber-hide');
		}
	}).fail(function(data) {
		$btn.removeAttr('disabled');
		$btn.html('Reload cache');

		jQuery('.aweber-alert-negative').find('p').html('An unexpected error occured. Please check your internet connection and try again');
		jQuery('.aweber-alert-negative').removeClass('aweber-hide');
	});
});
