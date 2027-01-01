/**
 * Starts WordPress with WooCommerce and this plugin in WordPress Playground, and runs PHP in it.
 */
import { runCLI } from '@wp-playground/cli';
import { fileURLToPath } from 'node:url';

const pluginDir = fileURLToPath( new URL( '../..', import.meta.url ) );
const helperPlugin = fileURLToPath( new URL( './helper-plugin.php', import.meta.url ) );
const MARKER = '@@OCRW_JSON@@';

/**
 * Start the site. WooCommerce comes from wordpress.org.
 *
 * @return {Promise<{ server: import('@wp-playground/cli').RunCLIServer, php: (code: string) => Promise<any>, url: string }>}
 */
export async function startSite() {
	const server = await runCLI( {
		command: 'server',
		php: process.env.OCRW_E2E_PHP ?? '8.3',
		wp: process.env.OCRW_E2E_WP ?? 'latest',
		port: Number( process.env.OCRW_E2E_PORT ?? 9451 ),
		quiet: true,
		mount: [
			{ hostPath: pluginDir, vfsPath: '/wordpress/wp-content/plugins/order-codes-report-woocommerce' },
			{ hostPath: helperPlugin, vfsPath: '/wordpress/wp-content/mu-plugins/ocrw-e2e-helper.php' },
		],
		blueprint: {
			steps: [
				{
					step: 'installPlugin',
					pluginData: { resource: 'wordpress.org/plugins', slug: 'woocommerce' },
					options: { activate: true },
				},
				{ step: 'activatePlugin', pluginPath: 'order-codes-report-woocommerce/order-codes-report-woocommerce.php' },
			],
		},
	} );

	// The Playground server answers its very first HTTP request with a redirect to the same URL.
	await fetch( `${ server.serverUrl }/`, { redirect: 'manual' } );

	/**
	 * Run PHP inside WordPress and return what the code passed to ocrw_e2e_out().
	 *
	 * @param {string} code PHP statements, run after WordPress loaded.
	 */
	const php = async ( code ) => {
		const response = await server.playground.run( {
			code: `<?php require '/wordpress/wp-load.php'; use OpenWPClub\\OrderCodesReport as O; function ocrw_e2e_out( $value ) { echo "${ MARKER }" . wp_json_encode( $value ); } ${ code }`,
		} );
		const text = response.text;
		const at = text.lastIndexOf( MARKER );
		if ( at === -1 ) {
			throw new Error( `PHP gave no result:\n${ text }\n${ response.errors ?? '' }` );
		}
		return JSON.parse( text.slice( at + MARKER.length ) );
	};

	return { server, php, url: server.serverUrl };
}
