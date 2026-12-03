/*!     select_component.js
 *
 *     Inspector sidebar controls for picking a List and Sign Up Form.
 *     Selecting either applies immediately - no separate Save step, matching
 *     how WPForms/Gravity Forms blocks behave (the canvas preview updates
 *     as soon as you pick a form).
 */

const { Component } = wp.element;
const { Notice, SelectControl, Spinner } = wp.components;

export const INACTIVE_FORM_WARNING = 'This form is no longer active in your AWeber account. '
    + 'Choose a different form, or republish/reactivate it in AWeber.';

// The sidebar remounts this component on every block selection, so share one request across mounts.
// Expire it after 5 minutes so forms created in AWeber appear without a page reload.
const SHORTCODES_TTL_MS = 5 * 60 * 1000;
let shortcodesRequest = null;
let shortcodesRequestedAt = 0;

export function loadShortcodes() {
    if (shortcodesRequest && Date.now() - shortcodesRequestedAt > SHORTCODES_TTL_MS) {
        shortcodesRequest = null;
    }
    if (!shortcodesRequest) {
        shortcodesRequestedAt = Date.now();
        shortcodesRequest = fetch(ajaxurl + '?action=get_aweber_webform_shortcodes&nonce=' + gutenberg_php_vars.aweber_nonce.get_aweber_webform_shortcodes)
            .then(response => response.json())
            .then(
                (result) => {
                    // An account with only inactive forms gets an error with inactive_short_codes.
                    // That result does not change on the next request, so keep it until it expires.
                    if (!result || (result.status === 'error' && !Array.isArray(result.inactive_short_codes))) {
                        shortcodesRequest = null;
                    }
                    return result;
                },
                (error) => {
                    shortcodesRequest = null;
                    throw error;
                }
            );
    }
    return shortcodesRequest;
}

/**
 * Get the state of a saved form, from a get_aweber_webform_shortcodes result.
 *
 * Returns 'none' when no form is saved, 'active' when the form is in
 * short_codes, 'inactive' when it is in inactive_short_codes, 'missing'
 * when the form is in neither, and 'unknown' when the result cannot tell.
 * Split tests are always active, but the pickers no longer list them.
 */
export function getSelectionStatus(result, value) {
    if (!value) {
        return 'none';
    }
    if (!result || /-split_tests$/.test(value)) {
        return 'unknown';
    }
    const contains = (items) => Array.isArray(items) && items.some((item) => item.value === value);
    if (contains(result.inactive_short_codes)) {
        return 'inactive';
    }
    if (result.status === 'error' || !Array.isArray(result.short_codes) || result.short_codes.length === 0) {
        return 'unknown';
    }
    return contains(result.short_codes) ? 'active' : 'missing';
}

export default class AWeberSelectClass extends Component {
    constructor(props) {
        super(props);

        this.state = {
            isLoaded: false,
            error: false,
            message: 'Loading your AWeber lists and forms...',
            result: null,
            shortcodes: []
        };

        this.listSelected = this.listSelected.bind(this);
        this.shortcodeSelected = this.shortcodeSelected.bind(this);
    };

    componentDidMount() {
        this._isMounted = true;
        loadShortcodes()
            .then(
                (result) => {
                    if (!this._isMounted) {
                        return;
                    }
                    if (!result || result.status === 'error') {
                        this.setState({
                            isLoaded: true,
                            error: true,
                            message: result ? result.message : 'Something went wrong. Please try again.',
                            result: result
                        });
                        return;
                    }
                    if (!Array.isArray(result.short_codes) || result.short_codes.length === 0) {
                        this.setState({
                            isLoaded: true,
                            error: true,
                            message: 'No short codes found for the selected list.'
                        });
                        return;
                    }

                    let shortcodes = [];
                    let options = [];
                    let currentListId = result.short_codes[0].list_id;
                    let currentListName = result.short_codes[0].list_name;
                    for (let i = 0; i < result.short_codes.length; i++) {
                        if (currentListId != result.short_codes[i].list_id) {
                            shortcodes.push({
                                list_id: currentListId,
                                list_name: currentListName,
                                options: options
                            });
                            options = [];
                            currentListId = result.short_codes[i].list_id;
                            currentListName = result.short_codes[i].list_name;
                        }
                        options.push({ name: result.short_codes[i].text, value: result.short_codes[i].value });
                    }
                    if (options.length > 0) {
                        shortcodes.push({
                            list_id: currentListId,
                            list_name: currentListName,
                            options: options
                        });
                    }
                    // Inactive forms are not choices, but their lists stay in the list dropdown.
                    (result.inactive_short_codes || []).forEach((item) => {
                        if (!shortcodes.some((shortcode) => shortcode.list_id === item.list_id)) {
                            shortcodes.push({
                                list_id: item.list_id,
                                list_name: item.list_name,
                                options: []
                            });
                        }
                    });

                    this.setState({
                        isLoaded: true,
                        error: false,
                        result: result,
                        shortcodes: shortcodes
                    });
                },
                (error) => {
                    if (!this._isMounted) {
                        return;
                    }
                    this.setState({
                        isLoaded: true,
                        error: true,
                        message: 'Something went wrong. Please try again.'
                    });
                }
            );
    };

    componentWillUnmount() {
        this._isMounted = false;
    };

    listSelected(listId) {
        const selectedList = this.state.shortcodes.find((shortcode) => shortcode.list_id === listId);
        this.props.setAttributes({
            // Picking a new list always clears whatever form was chosen for
            // the old one - it's no longer a valid selection for this list.
            selectedShortCode: '',
            selectedListId: listId,
            selectedListName: selectedList ? selectedList.list_name : '',
            selectedFormName: ''
        });
    };

    shortcodeSelected(value) {
        const selectedList = this.state.shortcodes.find(
            (shortcode) => shortcode.list_id === this.props.attributes.selectedListId
        );
        const selectedOption = selectedList && selectedList.options.find((option) => option.value === value);
        this.props.setAttributes({
            selectedShortCode: value,
            selectedFormName: selectedOption ? selectedOption.name : ''
        });
    };

    // An extra option for a saved form that is not active, so the editor can see what is selected.
    // The saved attributes do not change.
    staleOption(status) {
        const value = this.props.attributes.selectedShortCode;
        if (status === 'inactive') {
            const item = this.state.result.inactive_short_codes.find((shortcode) => shortcode.value === value);
            return { label: item.text + ' (no longer active)', value: value, disabled: true };
        }
        const name = this.props.attributes.selectedFormName || ('Form ' + value.split('-')[1]);
        return { label: name + ' (no longer available)', value: value, disabled: true };
    };

    render() {
        if (!this.state.isLoaded) {
            return <Spinner />;
        }
        const status = getSelectionStatus(this.state.result, this.props.attributes.selectedShortCode);
        const isStale = status === 'inactive' || status === 'missing';
        const warning = <Notice status="warning" isDismissible={false}>{INACTIVE_FORM_WARNING}</Notice>;
        if (this.state.error) {
            return (
                <>
                    <p className="aweber-block-error" dangerouslySetInnerHTML={{ __html: this.state.message }} />
                    {/* No active forms: there is no form picker, so show the label of the saved form. */}
                    {isStale && <p className="aweber-selected-inactive-form">{'Selected form: ' + this.staleOption(status).label}</p>}
                    {isStale && warning}
                </>
            );
        }

        const shortcodes = this.state.shortcodes.slice();
        // Blocks placed before selectedListId existed only have the older
        // selectedShortCode attribute - fall back to deriving the list id
        // from it (it's the shortcode's own first "-"-separated segment)
        // rather than leaving the sidebar blank and making someone re-pick
        // a list/form that's already actually selected.
        const selectedListId = this.props.attributes.selectedListId
            || (this.props.attributes.selectedShortCode || '').split('-')[0]
            || '';
        if (selectedListId && !shortcodes.some((shortcode) => shortcode.list_id === selectedListId)) {
            shortcodes.push({
                list_id: selectedListId,
                list_name: this.props.attributes.selectedListName || ('List ' + selectedListId),
                options: []
            });
        }
        const selectedList = shortcodes.find((shortcode) => shortcode.list_id === selectedListId);
        let formOptions = selectedList
            ? selectedList.options.map((option) => ({ label: option.name, value: option.value }))
            : [];
        if (isStale && this.props.attributes.selectedShortCode.split('-')[0] === selectedListId) {
            formOptions = formOptions.concat([this.staleOption(status)]);
        }

        return (
            <>
                <SelectControl
                    label="List"
                    value={selectedListId}
                    options={[{ label: 'Select a list', value: '' }].concat(
                        shortcodes.map((shortcode) => ({ label: shortcode.list_name, value: shortcode.list_id }))
                    )}
                    onChange={this.listSelected}
                />
                {selectedList &&
                    <SelectControl
                        label="Sign Up Form"
                        value={this.props.attributes.selectedShortCode || ''}
                        options={[{ label: 'Select a form', value: '' }].concat(formOptions)}
                        onChange={this.shortcodeSelected}
                        help="Selecting a different form updates the preview immediately."
                    />
                }
                {selectedList && isStale && warning}
            </>
        );
    };
};
