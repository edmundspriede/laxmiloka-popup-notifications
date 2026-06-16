# Laxmiloka Popup Notifications

A shared **Interactivity API** popup/toast service. It owns a single store
namespace — `laxmiloka/popups` — and is loaded on every front-end page, so any
other Interactivity widget (your forms included) can raise popups without
importing anything from this plugin.

## Popup model

Every popup takes three parameters:

| Param          | Type      | Meaning |
| -------------- | --------- | ------- |
| `message`      | string    | The text shown to the user. |
| `type`         | string    | `notification` (blue), `success` (green) or `error` (red). Drives the colour + icon. |
| `destructable` | boolean   | `true` → **self-destructable**: auto-dismisses after the configured time. `false` → **needs user input**: shows a blocking close button and stays until clicked. |
| `linkUrl`      | string    | *Optional.* When set, renders a clickable action link under the message. |
| `linkText`     | string    | *Optional.* Label for the action link (defaults to `linkUrl`). |

```js
// Popup with an action link:
popups.actions.add( {
    message: 'Your account has been created.',
    type: 'success',
    destructable: false,
    linkUrl: '/login',
    linkText: 'please login here',
} );
```

## Configuration

| What            | Constant (wp-config.php)          | Option         | Filter           | Default        |
| --------------- | --------------------------------- | -------------- | ---------------- | -------------- |
| Anchor position | `define( 'LPN_POSITION', '…' );`  | `lpn_position` | `lpn/position`   | `bottom-right` |
| Auto-dismiss ms | `define( 'LPN_DURATION', 8000 );` | `lpn_duration` | `lpn/duration`   | `5000`         |

Valid positions: `top-left`, `top-right`, `top-center`, `bottom-left`,
`bottom-right`, `bottom-center`.

## Using it from another Interactivity API widget

Grab the shared store **by namespace** and call its actions. You do **not**
need to import this plugin's JS — only make sure the `lpn-popups` script module
is on the page (it is enqueued globally on the front end).

```js
import { store } from '@wordpress/interactivity';

const popups = store( 'laxmiloka/popups' );

// Full form — message, type, destructable:
popups.actions.add( { message: 'Saved!', type: 'success', destructable: true } );

// Convenience wrappers (notification/success default to self-destruct, error to blocking):
popups.actions.notify( 'Heads up.' );          // auto-dismiss
popups.actions.success( 'Profile updated.' );  // auto-dismiss
popups.actions.error( 'Could not save.' );     // blocking close button

// add() returns an id, so you can dismiss a popup early if you need to:
const id = popups.actions.notify( 'Uploading…', false ); // blocking
popups.actions.remove( id );
```

### Making the module available to your widget

The popup module is enqueued on every front-end page, so it is already there.
If you want to be explicit (recommended for a hard dependency), declare it when
you register your own script module:

```php
wp_register_script_module(
    'my-widget',
    plugin_dir_url( __FILE__ ) . 'assets/js/frontend.js',
    array( '@wordpress/interactivity', 'lpn-popups' ), // <- ensures load order
    '1.0.0'
);
```

### Concrete example — wiring it into the provider-registration form

In `laxmiloka-provider-registration/assets/js/frontend.js`, at the top:

```js
import { store } from '@wordpress/interactivity';
const popups = store( 'laxmiloka/popups' );
```

Then inside the existing `*submit()` action, replace the inline `state.error` /
success handling with popups:

```js
if ( json.success ) {
    state.created = true;
    popups.actions.success( ( json.data && json.data.message ) || 'Registration complete.' );
} else {
    popups.actions.error( ( json.data && json.data.message ) || 'Something went wrong.' );
}
```

## Try it

Put `[lpn_demo]` on any page. The three buttons live in their **own** store
(`laxmiloka/popup-demo`, see `assets/js/demo.js`) and drive the shared popup
store — a complete, copyable cross-widget example.
