/**
 * Demo widget for [lpn_demo].
 *
 * This is a SEPARATE Interactivity store ("laxmiloka/popup-demo") that drives
 * the shared popup service. It is the exact pattern any other widget — your
 * Interactivity API forms included — would use to raise popups.
 *
 * The only requirement is that the "lpn-popups" script module is loaded on the
 * page (it is enqueued globally, and declared as a dependency of this module).
 */
import { store } from '@wordpress/interactivity';

// Grab the shared store by namespace. No need to import frontend.js.
const popups = store( 'laxmiloka/popups' );

store( 'laxmiloka/popup-demo', {
	actions: {
		notify() {
			popups.actions.add( {
				message: 'Heads up — this is a notification.',
				type: 'notification',
				destructable: true, // self-destructs after the configured time
			} );
		},
		success() {
			popups.actions.add( {
				message: 'All done. Your changes were saved.',
				type: 'success',
				destructable: true,
			} );
		},
		error() {
			popups.actions.add( {
				message: 'Something went wrong — please review and try again.',
				type: 'error',
				destructable: false, // blocking: stays until the user closes it
			} );
		},
	},
} );
