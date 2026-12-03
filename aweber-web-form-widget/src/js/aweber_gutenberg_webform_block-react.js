/******/ (function(modules) { // webpackBootstrap
/******/ 	// The module cache
/******/ 	var installedModules = {};
/******/
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/
/******/ 		// Check if module is in cache
/******/ 		if(installedModules[moduleId]) {
/******/ 			return installedModules[moduleId].exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = installedModules[moduleId] = {
/******/ 			i: moduleId,
/******/ 			l: false,
/******/ 			exports: {}
/******/ 		};
/******/
/******/ 		// Execute the module function
/******/ 		modules[moduleId].call(module.exports, module, module.exports, __webpack_require__);
/******/
/******/ 		// Flag the module as loaded
/******/ 		module.l = true;
/******/
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/
/******/
/******/ 	// expose the modules object (__webpack_modules__)
/******/ 	__webpack_require__.m = modules;
/******/
/******/ 	// expose the module cache
/******/ 	__webpack_require__.c = installedModules;
/******/
/******/ 	// define getter function for harmony exports
/******/ 	__webpack_require__.d = function(exports, name, getter) {
/******/ 		if(!__webpack_require__.o(exports, name)) {
/******/ 			Object.defineProperty(exports, name, {
/******/ 				configurable: false,
/******/ 				enumerable: true,
/******/ 				get: getter
/******/ 			});
/******/ 		}
/******/ 	};
/******/
/******/ 	// getDefaultExport function for compatibility with non-harmony modules
/******/ 	__webpack_require__.n = function(module) {
/******/ 		var getter = module && module.__esModule ?
/******/ 			function getDefault() { return module['default']; } :
/******/ 			function getModuleExports() { return module; };
/******/ 		__webpack_require__.d(getter, 'a', getter);
/******/ 		return getter;
/******/ 	};
/******/
/******/ 	// Object.prototype.hasOwnProperty.call
/******/ 	__webpack_require__.o = function(object, property) { return Object.prototype.hasOwnProperty.call(object, property); };
/******/
/******/ 	// __webpack_public_path__
/******/ 	__webpack_require__.p = "";
/******/
/******/ 	// Load entry module and return exports
/******/ 	return __webpack_require__(__webpack_require__.s = 0);
/******/ })
/************************************************************************/
/******/ ([
/* 0 */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
Object.defineProperty(__webpack_exports__, "__esModule", { value: true });
/* harmony import */ var __WEBPACK_IMPORTED_MODULE_0__icons_icons_js__ = __webpack_require__(1);
/* harmony import */ var __WEBPACK_IMPORTED_MODULE_1__components_select_component_js__ = __webpack_require__(2);
/* harmony import */ var __WEBPACK_IMPORTED_MODULE_2__components_form_preview_js__ = __webpack_require__(3);
/* harmony import */ var __WEBPACK_IMPORTED_MODULE_3__css_aweber_gutenberg_webform_block_css__ = __webpack_require__(4);
/* harmony import */ var __WEBPACK_IMPORTED_MODULE_3__css_aweber_gutenberg_webform_block_css___default = __webpack_require__.n(__WEBPACK_IMPORTED_MODULE_3__css_aweber_gutenberg_webform_block_css__);
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }
/*!     aweber_gutenberg_webform_block.js
 *
 *     Create custom AWeber Signup form block in the Gutenberg Editor in wordpress.
 */

const {
  __
} = wp.i18n;

// Import registerBlockType() from wp.blocks
const {
  registerBlockType
} = wp.blocks;

// InspectorControls moved from wp.editor to wp.blockEditor in modern WP -
// wp.editor still re-exports it for back-compat, so fall back to that on
// older installs.
const {
  InspectorControls
} = wp.blockEditor || wp.editor;
const {
  PanelBody,
  Placeholder
} = wp.components;
// Block API v1 and a class component (no hooks) keep the block working back to WP 5.0,
// so the plugin can keep its WordPress 4.7 minimum.
const {
  Component,
  Fragment
} = wp.element;

// Import the AWeber ICONS


// Sidebar picker (List + Sign Up Form) and the live form preview shown in
// the canvas once a form's selected.



// Import the Stylesheet to style the AWeber Block

class AWeberBlockEdit extends Component {
  constructor(props) {
    super(props);
    this.hasAutoOpened = false;
    this.state = {
      shortcodesResult: null
    };
  }
  componentDidMount() {
    this._isMounted = true;
    this.maybeOpenSidebar();
    this.loadSelectionStatus();
  }
  // The form list tells if the saved form is still active. The preview does not wait for it.
  loadSelectionStatus() {
    Object(__WEBPACK_IMPORTED_MODULE_1__components_select_component_js__["d" /* loadShortcodes */])().then(result => this.setShortcodesResult(result), () => this.setShortcodesResult(null));
  }
  componentWillUnmount() {
    this._isMounted = false;
  }
  setShortcodesResult(result) {
    if (this._isMounted) {
      this.setState({
        shortcodesResult: result
      });
    }
  }
  componentDidUpdate(prevProps) {
    if (prevProps.isSelected !== this.props.isSelected) {
      this.maybeOpenSidebar();
    }
    // The sidebar can load a newer form list after the cached one expires.
    if (prevProps.attributes.selectedShortCode !== this.props.attributes.selectedShortCode) {
      this.loadSelectionStatus();
    }
  }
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
  }
  render() {
    var props = this.props;
    var shortcode = props.attributes.selectedShortCode;
    var shortcodeSeperated = shortcode ? shortcode.split('-') : [];
    var status = Object(__WEBPACK_IMPORTED_MODULE_1__components_select_component_js__["c" /* getSelectionStatus */])(this.state.shortcodesResult, shortcode);
    var canvas;
    if (shortcode === '') {
      canvas = wp.element.createElement(Placeholder, {
        icon: __WEBPACK_IMPORTED_MODULE_0__icons_icons_js__["a" /* default */].aweber,
        label: __('Sign Up Form'),
        instructions: __('Select a list and form using the panel on the right.')
      });
    } else if (status === 'inactive' || status === 'missing') {
      // A form that is not active has no form script. Show the warning in place of its preview.
      canvas = wp.element.createElement(Placeholder, {
        icon: __WEBPACK_IMPORTED_MODULE_0__icons_icons_js__["a" /* default */].aweber,
        label: __('Sign Up Form'),
        instructions: __WEBPACK_IMPORTED_MODULE_1__components_select_component_js__["a" /* INACTIVE_FORM_WARNING */]
      });
    } else {
      canvas = wp.element.createElement(__WEBPACK_IMPORTED_MODULE_2__components_form_preview_js__["a" /* default */], {
        key: shortcode,
        listId: shortcodeSeperated[0],
        formId: shortcodeSeperated[1]
      });
    }
    return wp.element.createElement(Fragment, null, wp.element.createElement(InspectorControls, null, wp.element.createElement(PanelBody, {
      title: __('Sign Up Form'),
      initialOpen: true
    }, wp.element.createElement(__WEBPACK_IMPORTED_MODULE_1__components_select_component_js__["b" /* default */], _extends({
      setAttributes: props.setAttributes
    }, props)))), wp.element.createElement("div", {
      className: "aweber-placeholder"
    }, canvas));
  }
}
;

// Register the AWeber Sign up form Block with Gutenberg.
registerBlockType('aweber-signupform-block/aweber-shortcode', {
  title: __('Add an AWeber Sign Up Form'),
  icon: __WEBPACK_IMPORTED_MODULE_0__icons_icons_js__["a" /* default */].aweber,
  category: 'common',
  attributes: {
    selectedShortCode: {
      type: 'string',
      default: ''
    },
    // Kept selected even before a form is chosen, so re-opening the
    // block editor shows the right list pre-selected in the sidebar.
    selectedListId: {
      type: 'string',
      default: ''
    },
    // Human-readable names, purely for the sidebar/canvas display - the
    // front-end output is still just the shortcode itself (see save()).
    selectedListName: {
      type: 'string',
      default: ''
    },
    selectedFormName: {
      type: 'string',
      default: ''
    }
  },
  edit: AWeberBlockEdit,
  save: function (props) {
    // This function is executed, Once the Wordpress homepage loads.
    var shortcodeSeperated = props.attributes.selectedShortCode;

    // If the Signup Form not selected. then just return empty Div.
    if (shortcodeSeperated === '') {
      return wp.element.createElement("div", null);
    }

    // Split the shortcode and return the HTML.
    shortcodeSeperated = shortcodeSeperated.split('-');
    return wp.element.createElement("div", null, "[aweber listid=", shortcodeSeperated[0], " formid=", shortcodeSeperated[1], " formtype=", shortcodeSeperated[2], "]");
  }
});

/***/ }),
/* 1 */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
/*!     Icons.js
 *
 *     Return the AWeber ICONS.
 */

const icons = {};
icons.aweber = wp.element.createElement("svg", {
  version: "1.2",
  xmlns: "http://www.w3.org/2000/svg",
  width: "24",
  height: "24",
  viewBox: "0 0 475 475",
  overflow: "visible"
}, wp.element.createElement("g", {
  transform: "translate(0,-20)"
}, wp.element.createElement("path", {
  fill: "#246BE8",
  d: "M282.7,0c-11.7,0-22.8,5.2-29.9,14.3c-50.7,64.8-81.3,141.4-95.2,217.5 c-12.1,66.6-6.4,151.3,16.2,229.3c4.7,16.2,12.8,27.5,76.8,27.5l0,0l0,0c172.6,0,249.3-67.3,249.3-244.5l0,0 C500,72.4,426.8,0,282.7,0 M278.1,466.6c-10.5,5.3-23.3,1.2-28.7-9c-0.1-0.2-0.1-0.3-0.2-0.5l0,0c-34.7-66-46.3-140.9-32.8-215.3 c13.5-74.5,50.9-141,106.9-191.4l0,0c0.1-0.1,0.3-0.3,0.4-0.4c8.8-7.7,22.3-7,30.1,1.6c7.9,8.6,7.1,21.8-1.7,29.4 c-0.1,0.1-0.2,0.2-0.4,0.3l0,0c-47.4,42.9-81.3,100.7-93.5,167.7c-12.1,66.8-0.6,132.3,28.6,188.5l-0.1,0.1c0.2,0.3,0.4,0.6,0.5,0.9 C292.7,448.8,288.5,461.4,278.1,466.6 M407.9,154c-0.2,0.2-0.5,0.3-0.8,0.5c-34.7,27.4-59.8,65-68.5,108.8 c-8.8,44,0.3,87.1,22.5,123.6l-0.2,0.1c0.2,0.3,0.4,0.5,0.6,0.8c3.6,6.3,0.9,14-6.2,17.2c-7.1,3.2-15.7,0.8-19.4-5.5 c-0.1-0.2-0.2-0.4-0.3-0.6l0,0c-25.2-41.4-35.4-90.2-25.5-140c9.9-49.7,38.4-92.4,78-123.5l0,0c0.3-0.2,0.5-0.5,0.8-0.7 c6-4.6,15.2-4.1,20.4,1.3C414.6,141.2,413.9,149.3,407.9,154 M76.8,430.4c1.7,8.6-8.9,14.5-15.5,8.5C23.6,404.8,0,361.5,0,244.2l0,0 C0,93.4,59.2,29,139.8,7.1c8-2.2,14.6,6.4,10.4,13.4c-36.6,60.3-62.1,127.3-74.8,197.1C62.6,288.3,63.1,360.7,76.8,430.4z"
})));
/* harmony default export */ __webpack_exports__["a"] = (icons);

/***/ }),
/* 2 */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
/* harmony export (immutable) */ __webpack_exports__["d"] = loadShortcodes;
/* harmony export (immutable) */ __webpack_exports__["c"] = getSelectionStatus;
/*!     select_component.js
 *
 *     Inspector sidebar controls for picking a List and Sign Up Form.
 *     Selecting either applies immediately - no separate Save step, matching
 *     how WPForms/Gravity Forms blocks behave (the canvas preview updates
 *     as soon as you pick a form).
 */

const {
  Component
} = wp.element;
const {
  Notice,
  SelectControl,
  Spinner
} = wp.components;
const INACTIVE_FORM_WARNING = 'This form is no longer active in your AWeber account. ' + 'Choose a different form, or republish/reactivate it in AWeber.';
/* harmony export (immutable) */ __webpack_exports__["a"] = INACTIVE_FORM_WARNING;


// The sidebar remounts this component on every block selection, so share one request across mounts.
// Expire it after 5 minutes so forms created in AWeber appear without a page reload.
const SHORTCODES_TTL_MS = 5 * 60 * 1000;
let shortcodesRequest = null;
let shortcodesRequestedAt = 0;
function loadShortcodes() {
  if (shortcodesRequest && Date.now() - shortcodesRequestedAt > SHORTCODES_TTL_MS) {
    shortcodesRequest = null;
  }
  if (!shortcodesRequest) {
    shortcodesRequestedAt = Date.now();
    shortcodesRequest = fetch(ajaxurl + '?action=get_aweber_webform_shortcodes&nonce=' + gutenberg_php_vars.aweber_nonce.get_aweber_webform_shortcodes).then(response => response.json()).then(result => {
      // An account with only inactive forms gets an error with inactive_short_codes.
      // That result does not change on the next request, so keep it until it expires.
      if (!result || result.status === 'error' && !Array.isArray(result.inactive_short_codes)) {
        shortcodesRequest = null;
      }
      return result;
    }, error => {
      shortcodesRequest = null;
      throw error;
    });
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
function getSelectionStatus(result, value) {
  if (!value) {
    return 'none';
  }
  if (!result || /-split_tests$/.test(value)) {
    return 'unknown';
  }
  const contains = items => Array.isArray(items) && items.some(item => item.value === value);
  if (contains(result.inactive_short_codes)) {
    return 'inactive';
  }
  if (result.status === 'error' || !Array.isArray(result.short_codes) || result.short_codes.length === 0) {
    return 'unknown';
  }
  return contains(result.short_codes) ? 'active' : 'missing';
}
class AWeberSelectClass extends Component {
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
  }
  componentDidMount() {
    this._isMounted = true;
    loadShortcodes().then(result => {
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
        options.push({
          name: result.short_codes[i].text,
          value: result.short_codes[i].value
        });
      }
      if (options.length > 0) {
        shortcodes.push({
          list_id: currentListId,
          list_name: currentListName,
          options: options
        });
      }
      // Inactive forms are not choices, but their lists stay in the list dropdown.
      (result.inactive_short_codes || []).forEach(item => {
        if (!shortcodes.some(shortcode => shortcode.list_id === item.list_id)) {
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
    }, error => {
      if (!this._isMounted) {
        return;
      }
      this.setState({
        isLoaded: true,
        error: true,
        message: 'Something went wrong. Please try again.'
      });
    });
  }
  componentWillUnmount() {
    this._isMounted = false;
  }
  listSelected(listId) {
    const selectedList = this.state.shortcodes.find(shortcode => shortcode.list_id === listId);
    this.props.setAttributes({
      // Picking a new list always clears whatever form was chosen for
      // the old one - it's no longer a valid selection for this list.
      selectedShortCode: '',
      selectedListId: listId,
      selectedListName: selectedList ? selectedList.list_name : '',
      selectedFormName: ''
    });
  }
  shortcodeSelected(value) {
    const selectedList = this.state.shortcodes.find(shortcode => shortcode.list_id === this.props.attributes.selectedListId);
    const selectedOption = selectedList && selectedList.options.find(option => option.value === value);
    this.props.setAttributes({
      selectedShortCode: value,
      selectedFormName: selectedOption ? selectedOption.name : ''
    });
  }
  // An extra option for a saved form that is not active, so the editor can see what is selected.
  // The saved attributes do not change.
  staleOption(status) {
    const value = this.props.attributes.selectedShortCode;
    if (status === 'inactive') {
      const item = this.state.result.inactive_short_codes.find(shortcode => shortcode.value === value);
      return {
        label: item.text + ' (no longer active)',
        value: value,
        disabled: true
      };
    }
    const name = this.props.attributes.selectedFormName || 'Form ' + value.split('-')[1];
    return {
      label: name + ' (no longer available)',
      value: value,
      disabled: true
    };
  }
  render() {
    if (!this.state.isLoaded) {
      return wp.element.createElement(Spinner, null);
    }
    const status = getSelectionStatus(this.state.result, this.props.attributes.selectedShortCode);
    const isStale = status === 'inactive' || status === 'missing';
    const warning = wp.element.createElement(Notice, {
      status: "warning",
      isDismissible: false
    }, INACTIVE_FORM_WARNING);
    if (this.state.error) {
      return wp.element.createElement(wp.element.Fragment, null, wp.element.createElement("p", {
        className: "aweber-block-error",
        dangerouslySetInnerHTML: {
          __html: this.state.message
        }
      }), isStale && wp.element.createElement("p", {
        className: "aweber-selected-inactive-form"
      }, 'Selected form: ' + this.staleOption(status).label), isStale && warning);
    }
    const shortcodes = this.state.shortcodes.slice();
    // Blocks placed before selectedListId existed only have the older
    // selectedShortCode attribute - fall back to deriving the list id
    // from it (it's the shortcode's own first "-"-separated segment)
    // rather than leaving the sidebar blank and making someone re-pick
    // a list/form that's already actually selected.
    const selectedListId = this.props.attributes.selectedListId || (this.props.attributes.selectedShortCode || '').split('-')[0] || '';
    if (selectedListId && !shortcodes.some(shortcode => shortcode.list_id === selectedListId)) {
      shortcodes.push({
        list_id: selectedListId,
        list_name: this.props.attributes.selectedListName || 'List ' + selectedListId,
        options: []
      });
    }
    const selectedList = shortcodes.find(shortcode => shortcode.list_id === selectedListId);
    let formOptions = selectedList ? selectedList.options.map(option => ({
      label: option.name,
      value: option.value
    })) : [];
    if (isStale && this.props.attributes.selectedShortCode.split('-')[0] === selectedListId) {
      formOptions = formOptions.concat([this.staleOption(status)]);
    }
    return wp.element.createElement(wp.element.Fragment, null, wp.element.createElement(SelectControl, {
      label: "List",
      value: selectedListId,
      options: [{
        label: 'Select a list',
        value: ''
      }].concat(shortcodes.map(shortcode => ({
        label: shortcode.list_name,
        value: shortcode.list_id
      }))),
      onChange: this.listSelected
    }), selectedList && wp.element.createElement(SelectControl, {
      label: "Sign Up Form",
      value: this.props.attributes.selectedShortCode || '',
      options: [{
        label: 'Select a form',
        value: ''
      }].concat(formOptions),
      onChange: this.shortcodeSelected,
      help: "Selecting a different form updates the preview immediately."
    }), selectedList && isStale && warning);
  }
}
/* harmony export (immutable) */ __webpack_exports__["b"] = AWeberSelectClass;

;

/***/ }),
/* 3 */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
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

const {
  Component
} = wp.element;
const MIN_HEIGHT = 150;
const MAX_HEIGHT = 2000;

// The parent cannot read a null-origin frame's size, so the frame reports it.
const HEIGHT_REPORTER = '<script>(function(){' + 'function send(){parent.postMessage({aweberPreviewHeight:document.documentElement.scrollHeight},"*");}' + 'window.addEventListener("load",send);' + 'if(window.ResizeObserver){new ResizeObserver(send).observe(document.documentElement);}' + 'send();' + '})();</script>';
function makeInert(element) {
  // pointer-events: none does not block keyboard focus. React versions differ on the inert prop, so set it on the DOM node.
  if (element) {
    element.setAttribute('inert', '');
  }
}
;
class AWeberFormPreview extends Component {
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
  }
  componentDidMount() {
    this.fetchPreview();
  }
  componentWillUnmount() {
    this.setFrame(null);
  }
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
  }
  onMessage(event) {
    const frame = this.frame;
    if (!frame || event.source !== frame.contentWindow || !event.data) {
      return;
    }
    const height = parseInt(event.data.aweberPreviewHeight, 10);
    if (height > 0) {
      this.setState({
        height: Math.min(MAX_HEIGHT, Math.max(MIN_HEIGHT, height))
      });
    }
  }
  componentDidUpdate(prevProps) {
    if (prevProps.listId !== this.props.listId || prevProps.formId !== this.props.formId) {
      this.setState({
        isLoaded: false,
        error: false,
        html: ''
      });
      this.fetchPreview();
    }
  }
  fetchPreview() {
    const {
      listId,
      formId
    } = this.props;
    fetch(ajaxurl + '?action=get_aweber_form_preview' + '&listid=' + encodeURIComponent(listId) + '&formid=' + encodeURIComponent(formId) + '&nonce=' + gutenberg_php_vars.aweber_nonce.get_aweber_form_preview).then(response => response.json()).then(result => {
      if (!result || result.success === false || result.status === 'error') {
        const data = result && result.data;
        const message = result && result.message || data && data.message || typeof data === 'string' && data || 'Could not load the form preview. Please try again.';
        this.setState({
          isLoaded: true,
          error: true,
          html: message
        });
        return;
      }
      const html = result.data && result.data.html;
      this.setState({
        isLoaded: true,
        error: false,
        html: html || ''
      });
    }, () => {
      this.setState({
        isLoaded: true,
        error: true,
        html: 'Could not load the form preview. Please try again.'
      });
    });
  }
  render() {
    if (!this.state.isLoaded) {
      return wp.element.createElement("div", {
        className: "aweber-preview-loading"
      }, "Loading your form preview\u2026");
    }
    if (this.state.error) {
      return wp.element.createElement("div", {
        className: "aweber-block-error"
      }, this.state.html);
    }
    return wp.element.createElement("div", {
      className: "aweber-preview-frame",
      "aria-hidden": "true",
      ref: makeInert
    }, wp.element.createElement("iframe", {
      ref: this.setFrame,
      title: "AWeber sign up form preview",
      sandbox: "allow-scripts",
      srcDoc: '<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{margin:0;}</style></head><body>' + this.state.html + HEIGHT_REPORTER + '</body></html>',
      style: {
        height: this.state.height + 'px'
      }
    }));
  }
}
/* harmony export (immutable) */ __webpack_exports__["a"] = AWeberFormPreview;

;

/***/ }),
/* 4 */
/***/ (function(module, exports, __webpack_require__) {

var api = __webpack_require__(5);
            var content = __webpack_require__(6);

            content = content.__esModule ? content.default : content;

            if (typeof content === 'string') {
              content = [[module.i, content, '']];
            }

var options = {};

options.insert = "head";
options.singleton = false;

var update = api(content, options);



module.exports = content.locals || {};

/***/ }),
/* 5 */
/***/ (function(module, exports, __webpack_require__) {

"use strict";


var isOldIE = function isOldIE() {
  var memo;
  return function memorize() {
    if (typeof memo === 'undefined') {
      // Test for IE <= 9 as proposed by Browserhacks
      // @see http://browserhacks.com/#hack-e71d8692f65334173fee715c222cb805
      // Tests for existence of standard globals is to allow style-loader
      // to operate correctly into non-standard environments
      // @see https://github.com/webpack-contrib/style-loader/issues/177
      memo = Boolean(window && document && document.all && !window.atob);
    }

    return memo;
  };
}();

var getTarget = function getTarget() {
  var memo = {};
  return function memorize(target) {
    if (typeof memo[target] === 'undefined') {
      var styleTarget = document.querySelector(target); // Special case to return head of iframe instead of iframe itself

      if (window.HTMLIFrameElement && styleTarget instanceof window.HTMLIFrameElement) {
        try {
          // This will throw an exception if access to iframe is blocked
          // due to cross-origin restrictions
          styleTarget = styleTarget.contentDocument.head;
        } catch (e) {
          // istanbul ignore next
          styleTarget = null;
        }
      }

      memo[target] = styleTarget;
    }

    return memo[target];
  };
}();

var stylesInDom = [];

function getIndexByIdentifier(identifier) {
  var result = -1;

  for (var i = 0; i < stylesInDom.length; i++) {
    if (stylesInDom[i].identifier === identifier) {
      result = i;
      break;
    }
  }

  return result;
}

function modulesToDom(list, options) {
  var idCountMap = {};
  var identifiers = [];

  for (var i = 0; i < list.length; i++) {
    var item = list[i];
    var id = options.base ? item[0] + options.base : item[0];
    var count = idCountMap[id] || 0;
    var identifier = "".concat(id, " ").concat(count);
    idCountMap[id] = count + 1;
    var index = getIndexByIdentifier(identifier);
    var obj = {
      css: item[1],
      media: item[2],
      sourceMap: item[3]
    };

    if (index !== -1) {
      stylesInDom[index].references++;
      stylesInDom[index].updater(obj);
    } else {
      stylesInDom.push({
        identifier: identifier,
        updater: addStyle(obj, options),
        references: 1
      });
    }

    identifiers.push(identifier);
  }

  return identifiers;
}

function insertStyleElement(options) {
  var style = document.createElement('style');
  var attributes = options.attributes || {};

  if (typeof attributes.nonce === 'undefined') {
    var nonce =  true ? __webpack_require__.nc : null;

    if (nonce) {
      attributes.nonce = nonce;
    }
  }

  Object.keys(attributes).forEach(function (key) {
    style.setAttribute(key, attributes[key]);
  });

  if (typeof options.insert === 'function') {
    options.insert(style);
  } else {
    var target = getTarget(options.insert || 'head');

    if (!target) {
      throw new Error("Couldn't find a style target. This probably means that the value for the 'insert' parameter is invalid.");
    }

    target.appendChild(style);
  }

  return style;
}

function removeStyleElement(style) {
  // istanbul ignore if
  if (style.parentNode === null) {
    return false;
  }

  style.parentNode.removeChild(style);
}
/* istanbul ignore next  */


var replaceText = function replaceText() {
  var textStore = [];
  return function replace(index, replacement) {
    textStore[index] = replacement;
    return textStore.filter(Boolean).join('\n');
  };
}();

function applyToSingletonTag(style, index, remove, obj) {
  var css = remove ? '' : obj.media ? "@media ".concat(obj.media, " {").concat(obj.css, "}") : obj.css; // For old IE

  /* istanbul ignore if  */

  if (style.styleSheet) {
    style.styleSheet.cssText = replaceText(index, css);
  } else {
    var cssNode = document.createTextNode(css);
    var childNodes = style.childNodes;

    if (childNodes[index]) {
      style.removeChild(childNodes[index]);
    }

    if (childNodes.length) {
      style.insertBefore(cssNode, childNodes[index]);
    } else {
      style.appendChild(cssNode);
    }
  }
}

function applyToTag(style, options, obj) {
  var css = obj.css;
  var media = obj.media;
  var sourceMap = obj.sourceMap;

  if (media) {
    style.setAttribute('media', media);
  } else {
    style.removeAttribute('media');
  }

  if (sourceMap && typeof btoa !== 'undefined') {
    css += "\n/*# sourceMappingURL=data:application/json;base64,".concat(btoa(unescape(encodeURIComponent(JSON.stringify(sourceMap)))), " */");
  } // For old IE

  /* istanbul ignore if  */


  if (style.styleSheet) {
    style.styleSheet.cssText = css;
  } else {
    while (style.firstChild) {
      style.removeChild(style.firstChild);
    }

    style.appendChild(document.createTextNode(css));
  }
}

var singleton = null;
var singletonCounter = 0;

function addStyle(obj, options) {
  var style;
  var update;
  var remove;

  if (options.singleton) {
    var styleIndex = singletonCounter++;
    style = singleton || (singleton = insertStyleElement(options));
    update = applyToSingletonTag.bind(null, style, styleIndex, false);
    remove = applyToSingletonTag.bind(null, style, styleIndex, true);
  } else {
    style = insertStyleElement(options);
    update = applyToTag.bind(null, style, options);

    remove = function remove() {
      removeStyleElement(style);
    };
  }

  update(obj);
  return function updateStyle(newObj) {
    if (newObj) {
      if (newObj.css === obj.css && newObj.media === obj.media && newObj.sourceMap === obj.sourceMap) {
        return;
      }

      update(obj = newObj);
    } else {
      remove();
    }
  };
}

module.exports = function (list, options) {
  options = options || {}; // Force single-tag solution on IE6-9, which has a hard limit on the # of <style>
  // tags it will allow on a page

  if (!options.singleton && typeof options.singleton !== 'boolean') {
    options.singleton = isOldIE();
  }

  list = list || [];
  var lastIdentifiers = modulesToDom(list, options);
  return function update(newList) {
    newList = newList || [];

    if (Object.prototype.toString.call(newList) !== '[object Array]') {
      return;
    }

    for (var i = 0; i < lastIdentifiers.length; i++) {
      var identifier = lastIdentifiers[i];
      var index = getIndexByIdentifier(identifier);
      stylesInDom[index].references--;
    }

    var newLastIdentifiers = modulesToDom(newList, options);

    for (var _i = 0; _i < lastIdentifiers.length; _i++) {
      var _identifier = lastIdentifiers[_i];

      var _index = getIndexByIdentifier(_identifier);

      if (stylesInDom[_index].references === 0) {
        stylesInDom[_index].updater();

        stylesInDom.splice(_index, 1);
      }
    }

    lastIdentifiers = newLastIdentifiers;
  };
};

/***/ }),
/* 6 */
/***/ (function(module, exports, __webpack_require__) {

// Imports
var ___CSS_LOADER_API_IMPORT___ = __webpack_require__(7);
exports = ___CSS_LOADER_API_IMPORT___(false);
// Module
exports.push([module.i, ".aweber-placeholder {\n\tmargin: 0;\n\tmin-height: 150px;\n\tfont-size: 13px;\n\toverflow: auto;\n\tfont-family: -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Oxygen-Sans,Ubuntu,Cantarell,Helvetica Neue,sans-serif;\n}\n.aweber-preview-frame {\n\tpadding: 4px;\n}\n.aweber-preview-loading {\n\tpadding: 36px 24px;\n\ttext-align: center;\n\tcolor: #6e6e8d;\n\tbackground-color: #f7f9fc;\n\tborder: 1px solid rgba(12, 46, 95, 0.08);\n\tborder-radius: 12px;\n}\n.aweber-sidebar-help {\n\tfont-size: 13px;\n\tcolor: #6e6e8d;\n\tpadding: 4px 16px;\n}\n.aweber-block-error {\n\tdisplay: block;\n    padding: 12px 14px;\n    font-weight: 600;\n    font-size: 13px;\n    line-height: 1.4;\n    color: #fff;\n    border-radius: 6px;\n    background-color: #c22e3d;\n}\n.aweber-block-error a, .aweber-block-error a:hover {\n\tcolor: #fff !important;\n\ttext-decoration: underline;\n}\n.aweber-preview-frame iframe {\n\tdisplay: block;\n\twidth: 100%;\n\tborder: 0;\n}\n", ""]);
// Exports
module.exports = exports;


/***/ }),
/* 7 */
/***/ (function(module, exports, __webpack_require__) {

"use strict";


/*
  MIT License http://www.opensource.org/licenses/mit-license.php
  Author Tobias Koppers @sokra
*/
// css base code, injected by the css-loader
// eslint-disable-next-line func-names
module.exports = function (useSourceMap) {
  var list = []; // return the list of modules as css string

  list.toString = function toString() {
    return this.map(function (item) {
      var content = cssWithMappingToString(item, useSourceMap);

      if (item[2]) {
        return "@media ".concat(item[2], " {").concat(content, "}");
      }

      return content;
    }).join('');
  }; // import a list of modules into the list
  // eslint-disable-next-line func-names


  list.i = function (modules, mediaQuery, dedupe) {
    if (typeof modules === 'string') {
      // eslint-disable-next-line no-param-reassign
      modules = [[null, modules, '']];
    }

    var alreadyImportedModules = {};

    if (dedupe) {
      for (var i = 0; i < this.length; i++) {
        // eslint-disable-next-line prefer-destructuring
        var id = this[i][0];

        if (id != null) {
          alreadyImportedModules[id] = true;
        }
      }
    }

    for (var _i = 0; _i < modules.length; _i++) {
      var item = [].concat(modules[_i]);

      if (dedupe && alreadyImportedModules[item[0]]) {
        // eslint-disable-next-line no-continue
        continue;
      }

      if (mediaQuery) {
        if (!item[2]) {
          item[2] = mediaQuery;
        } else {
          item[2] = "".concat(mediaQuery, " and ").concat(item[2]);
        }
      }

      list.push(item);
    }
  };

  return list;
};

function cssWithMappingToString(item, useSourceMap) {
  var content = item[1] || ''; // eslint-disable-next-line prefer-destructuring

  var cssMapping = item[3];

  if (!cssMapping) {
    return content;
  }

  if (useSourceMap && typeof btoa === 'function') {
    var sourceMapping = toComment(cssMapping);
    var sourceURLs = cssMapping.sources.map(function (source) {
      return "/*# sourceURL=".concat(cssMapping.sourceRoot || '').concat(source, " */");
    });
    return [content].concat(sourceURLs).concat([sourceMapping]).join('\n');
  }

  return [content].join('\n');
} // Adapted from convert-source-map (MIT)


function toComment(sourceMap) {
  // eslint-disable-next-line no-undef
  var base64 = btoa(unescape(encodeURIComponent(JSON.stringify(sourceMap))));
  var data = "sourceMappingURL=data:application/json;charset=utf-8;base64,".concat(base64);
  return "/*# ".concat(data, " */");
}

/***/ })
/******/ ]);