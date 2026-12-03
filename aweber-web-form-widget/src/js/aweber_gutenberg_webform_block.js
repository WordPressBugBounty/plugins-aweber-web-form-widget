/*!     aweber_gutenberg_webform_block.js
 *
 *     Create custom AWeber Signup form block in the Gutenberg Editor in wordpress.
 */

const { __ } = wp.i18n;

// Import registerBlockType() from wp.blocks
const { registerBlockType } = wp.blocks;

// InspectorControls moved from wp.editor to wp.blockEditor in modern WP -
// wp.editor still re-exports it for back-compat, so fall back to that on
// older installs.
const { InspectorControls } = wp.blockEditor || wp.editor;
const { PanelBody, Placeholder } = wp.components;
// Block API v1 and a class component (no hooks) keep the block working back to WP 5.0,
// so the plugin can keep its WordPress 4.7 minimum.
const { Component, Fragment } = wp.element;

// Import the AWeber ICONS
import icons from './icons/icons.js'

// Sidebar picker (List + Sign Up Form) and the live form preview shown in
// the canvas once a form's selected.
import AWeberSelectClass, { INACTIVE_FORM_WARNING, getSelectionStatus, loadShortcodes } from './components/select_component.js'
import AWeberFormPreview from './components/form_preview.js'

// Import the Stylesheet to style the AWeber Block
import './../css/aweber_gutenberg_webform_block.css'

class AWeberBlockEdit extends Component {
    constructor(props) {
        super(props);
        this.hasAutoOpened = false;
        this.state = {
            shortcodesResult: null
        };
    };

    componentDidMount() {
        this._isMounted = true;
        this.maybeOpenSidebar();
        this.loadSelectionStatus();
    };

    // The form list tells if the saved form is still active. The preview does not wait for it.
    loadSelectionStatus() {
        loadShortcodes().then(
            (result) => this.setShortcodesResult(result),
            () => this.setShortcodesResult(null)
        );
    };

    componentWillUnmount() {
        this._isMounted = false;
    };

    setShortcodesResult(result) {
        if (this._isMounted) {
            this.setState({ shortcodesResult: result });
        }
    };

    componentDidUpdate(prevProps) {
        if (prevProps.isSelected !== this.props.isSelected) {
            this.maybeOpenSidebar();
        }
        // The sidebar can load a newer form list after the cached one expires.
        if (prevProps.attributes.selectedShortCode !== this.props.attributes.selectedShortCode) {
            this.loadSelectionStatus();
        }
    };

    // Auto-open the settings sidebar the first time this block is
    // selected while still unconfigured, so the picker isn't hidden
    // behind a sidebar someone happened to have closed. Fires at most
    // once per block instance (not on every reselection) - both to
    // avoid forcing the sidebar back open on someone who's deliberately
    // closed it while setting this block up, and because repeatedly
    // dispatching this on every click was the prime suspect for the
    // live preview dropping out when reselecting the block.
    maybeOpenSidebar() {
        if (!this.props.isSelected || this.props.attributes.selectedShortCode !== '' || this.hasAutoOpened) {
            return;
        }
        this.hasAutoOpened = true;
        var editPostStore = wp.data.dispatch('core/edit-post');
        if (editPostStore && typeof editPostStore.openGeneralSidebar === 'function') {
            editPostStore.openGeneralSidebar('edit-post/block');
        }
    };

    render() {
        var props = this.props;
        var shortcode = props.attributes.selectedShortCode;
        var shortcodeSeperated = shortcode ? shortcode.split('-') : [];
        var status = getSelectionStatus(this.state.shortcodesResult, shortcode);
        var canvas;
        if (shortcode === '') {
            canvas = (
                <Placeholder
                    icon={icons.aweber}
                    label={__('Sign Up Form')}
                    instructions={__('Select a list and form using the panel on the right.')}
                />
            );
        } else if (status === 'inactive' || status === 'missing') {
            // A form that is not active has no form script. Show the warning in place of its preview.
            canvas = (
                <Placeholder
                    icon={icons.aweber}
                    label={__('Sign Up Form')}
                    instructions={INACTIVE_FORM_WARNING}
                />
            );
        } else {
            canvas = <AWeberFormPreview key={shortcode} listId={shortcodeSeperated[0]} formId={shortcodeSeperated[1]} />;
        }

        return (
            <Fragment>
                <InspectorControls>
                    <PanelBody title={__('Sign Up Form')} initialOpen={true}>
                        <AWeberSelectClass setAttributes={props.setAttributes} {...props} />
                    </PanelBody>
                </InspectorControls>
                <div className="aweber-placeholder">
                    {canvas}
                </div>
            </Fragment>
        );
    };
};

// Register the AWeber Sign up form Block with Gutenberg.
registerBlockType( 'aweber-signupform-block/aweber-shortcode', {
    title: __( 'Add an AWeber Sign Up Form' ),
    icon: icons.aweber,
    category: 'common',
    attributes: {
        selectedShortCode: {
            type: 'string',
            default: '',
        },
        // Kept selected even before a form is chosen, so re-opening the
        // block editor shows the right list pre-selected in the sidebar.
        selectedListId: {
            type: 'string',
            default: '',
        },
        // Human-readable names, purely for the sidebar/canvas display - the
        // front-end output is still just the shortcode itself (see save()).
        selectedListName: {
            type: 'string',
            default: '',
        },
        selectedFormName: {
            type: 'string',
            default: '',
        }
    },
    edit: AWeberBlockEdit,
    save: function(props) {
        // This function is executed, Once the Wordpress homepage loads.
        var shortcodeSeperated = props.attributes.selectedShortCode;

        // If the Signup Form not selected. then just return empty Div.
        if (shortcodeSeperated === '') {
            return <div />;
        }

        // Split the shortcode and return the HTML.
        shortcodeSeperated = shortcodeSeperated.split('-');
        return (
            <div>
                [aweber listid={shortcodeSeperated[0]} formid={shortcodeSeperated[1]} formtype={shortcodeSeperated[2]}]
            </div>
        );
    }
});
