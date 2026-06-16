/**
 * Laxmiloka Popup Notifications — shared Interactivity API store.
 *
 * This module owns the "laxmiloka/popups" namespace. Any other Interactivity
 * widget on the page can drive it WITHOUT importing this file directly:
 *
 *   import { store } from '@wordpress/interactivity';
 *   const popups = store( 'laxmiloka/popups' );
 *   popups.actions.add( { message: 'Saved!', type: 'success', destructable: true } );
 *
 * Initial state (position, defaultDuration) is seeded server-side via
 * wp_interactivity_state() in render_stack().
 */
import { store, getContext } from '@wordpress/interactivity';

/* Monotonic id source for popups created during this page view. */
let uid = 0;

const TYPES = [ 'notification', 'success', 'error' ];

const { state, actions } = store( 'laxmiloka/popups', {
	state: {
		/**
		 * ARIA role per popup, evaluated in each item's element scope:
		 * errors are assertive alerts, everything else is a polite status.
		 */
		get popupRole() {
			return getContext().popup.type === 'error' ? 'alert' : 'status';
		},
	},

	actions: {
		/**
		 * Push a popup onto the stack. This is the public entry point.
		 *
		 * @param {Object|string} payload Either a message string, or:
		 *   - message      {string}  Text to display.
		 *   - type         {string}  'notification' | 'success' | 'error'.
		 *   - destructable {boolean} true  → self-destructs after `duration`.
		 *                            false → stays until the user closes it.
		 *   - duration     {number}  Optional per-popup auto-dismiss ms.
		 *   - linkUrl      {string}  Optional action link href.
		 *   - linkText     {string}  Optional action link label (shown when linkUrl set).
		 * @return {number} The new popup's id (so callers can dismiss it early).
		 */
		add( payload ) {
			const opts = typeof payload === 'string' ? { message: payload } : payload || {};

			const type         = TYPES.includes( opts.type ) ? opts.type : 'notification';
			// Default to self-destructable when not explicitly set to false.
			const destructable = opts.destructable !== false;
			const id           = ++uid;

			state.popups = [
				...state.popups,
				{
					id,
					message: opts.message || '',
					type,
					destructable,
					duration: Number( opts.duration ) || 0,
					linkUrl: opts.linkUrl || '',
					linkText: opts.linkText || opts.linkUrl || '',
					leaving: false,
				},
			];

			return id;
		},

		/* Convenience wrappers — same three params, friendlier call sites. */
		notify( message, destructable = true ) {
			return actions.add( { message, type: 'notification', destructable } );
		},
		success( message, destructable = true ) {
			return actions.add( { message, type: 'success', destructable } );
		},
		error( message, destructable = false ) {
			return actions.add( { message, type: 'error', destructable } );
		},

		/** Close button handler — reads the popup from element context. */
		dismiss() {
			actions.remove( getContext().popup.id );
		},

		/** Animate out, then drop the popup from the stack. */
		remove( id ) {
			const popup = state.popups.find( ( p ) => p.id === id );
			if ( ! popup || popup.leaving ) {
				return;
			}
			popup.leaving = true; // triggers the .is-leaving exit transition
			setTimeout( () => {
				state.popups = state.popups.filter( ( p ) => p.id !== id );
			}, 260 );
		},
	},

	callbacks: {
		/**
		 * Runs once per popup on mount (data-wp-init). Self-destructable
		 * popups schedule their own removal; blocking ones wait for the user.
		 */
		scheduleDismiss() {
			const { popup } = getContext();
			if ( ! popup.destructable ) {
				return;
			}
			const ms = popup.duration || state.defaultDuration;
			setTimeout( () => actions.remove( popup.id ), ms );
		},
	},
} );
