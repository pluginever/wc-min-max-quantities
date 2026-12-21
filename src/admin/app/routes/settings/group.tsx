/**
 * External dependencies
 */
import { useParams } from '@byteever/router';

/**
 * Internal dependencies
 */
import GroupForm from './group-form';

export default function Group() {
	const { group } = useParams( { strict: false } );

	return <GroupForm key={ group } group={ String( group ) } />;
}
