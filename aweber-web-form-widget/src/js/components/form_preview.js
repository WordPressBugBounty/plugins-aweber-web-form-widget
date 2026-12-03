/*!     form_preview.js
 *
 *     Fetches and renders the real, live form for the Gutenberg block
 *     canvas - the exact same HTML the shortcode produces on the front end
 *     (via getAWeberFormPreview() in PHP, which just calls the same
 *     aweberShortcodeHandler() the front end uses), so what you see in the
 *     editor is what visitors actually get.
 *
 *     The returned snippet includes a <script> tag that renders the real
 *     form fields, and that markup comes from the AWeber account's own
 *     form content - not something this plugin can sanitize away while
 *     still showing a faithful preview. Render it in an iframe with
 *     sandbox="allow-scripts" and no allow-same-origin, so it runs in an
 *     opaque origin with no access to the editor's DOM, cookies or session.
 *     wp.components' SandBox is not used: on WP 6.3-6.8 it also sets
 *     allow-same-origin, which removes that isolation.
 */

const { Component } = wp.element;

const MIN_HEIGHT = 150;
const MAX_HEIGHT = 2000;

// The parent cannot read a null-origin frame's size, so the frame reports it.
const HEIGHT_REPORTER = '<script>(function(){'
    + 'function send(){parent.postMessage({aweberPreviewHeight:document.documentElement.scrollHeight},"*");}'
    + 'window.addEventListener("load",send);'
    + 'if(window.ResizeObserver){new ResizeObserver(send).observe(document.documentElement);}'
    + 'send();'
    + '})();</script>';

function makeInert(element) {
    // pointer-events: none does not block keyboard focus. React versions differ on the inert prop, so set it on the DOM node.
    if (element) {
        element.setAttribute('inert', '');
    }
};

export default class AWeberFormPreview extends Component {
    constructor(props) {
        super(props);
        this.state = {
            isLoaded: false,
            error: false,
            html: '',
            height: MIN_HEIGHT
        };
        this.frame = null;
        this.messageWindow = null;
        this.onMessage = this.onMessage.bind(this);
        this.setFrame = this.setFrame.bind(this);
    };

    componentDidMount() {
        this.fetchPreview();
    };

    componentWillUnmount() {
        this.setFrame(null);
    };

    // The block canvas may itself be an iframe, so listen on the window that owns the preview frame.
    setFrame(frame) {
        if (this.messageWindow) {
            this.messageWindow.removeEventListener('message', this.onMessage);
            this.messageWindow = null;
        }
        this.frame = frame;
        if (frame && frame.ownerDocument && frame.ownerDocument.defaultView) {
            this.messageWindow = frame.ownerDocument.defaultView;
            this.messageWindow.addEventListener('message', this.onMessage);
        }
    };

    onMessage(event) {
        const frame = this.frame;
        if (!frame || event.source !== frame.contentWindow || !event.data) {
            return;
        }
        const height = parseInt(event.data.aweberPreviewHeight, 10);
        if (height > 0) {
            this.setState({ height: Math.min(MAX_HEIGHT, Math.max(MIN_HEIGHT, height)) });
        }
    };

    componentDidUpdate(prevProps) {
        if (prevProps.listId !== this.props.listId || prevProps.formId !== this.props.formId) {
            this.setState({ isLoaded: false, error: false, html: '' });
            this.fetchPreview();
        }
    };

    fetchPreview() {
        const { listId, formId } = this.props;
        fetch(
            ajaxurl + '?action=get_aweber_form_preview'
            + '&listid=' + encodeURIComponent(listId)
            + '&formid=' + encodeURIComponent(formId)
            + '&nonce=' + gutenberg_php_vars.aweber_nonce.get_aweber_form_preview
        )
            .then(response => response.json())
            .then(
                (result) => {
                    if (!result || result.success === false || result.status === 'error') {
                        const data = result && result.data;
                        const message = (result && result.message)
                            || (data && data.message)
                            || (typeof data === 'string' && data)
                            || 'Could not load the form preview. Please try again.';
                        this.setState({ isLoaded: true, error: true, html: message });
                        return;
                    }
                    const html = result.data && result.data.html;
                    this.setState({ isLoaded: true, error: false, html: html || '' });
                },
                () => {
                    this.setState({ isLoaded: true, error: true, html: 'Could not load the form preview. Please try again.' });
                }
            );
    };

    render() {
        if (!this.state.isLoaded) {
            return <div className="aweber-preview-loading">Loading your form preview&hellip;</div>;
        }
        if (this.state.error) {
            return <div className="aweber-block-error">{this.state.html}</div>;
        }
        return (
            <div className="aweber-preview-frame" aria-hidden="true" ref={makeInert}>
                <iframe
                    ref={this.setFrame}
                    title="AWeber sign up form preview"
                    sandbox="allow-scripts"
                    srcDoc={'<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{margin:0;}</style></head><body>'
                        + this.state.html + HEIGHT_REPORTER + '</body></html>'}
                    style={{ height: this.state.height + 'px' }}
                />
            </div>
        );
    };
};
