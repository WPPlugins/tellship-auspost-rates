import { createRoot } from '@wordpress/element';
import App from './App';
import './style.scss';

const mount = document.getElementById( 'tellship-auspost-rates-admin' );
if ( mount ) {
	createRoot( mount ).render( <App /> );
}
