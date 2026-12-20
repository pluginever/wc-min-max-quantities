/**
 * External dependencies
 */
import { useParams } from '@byteever/router';
import {
	Button,
	Card,
	Conditions,
	Empty,
	Field,
	Flex,
	NumberInput,
	Page,
	Stack,
	Switch,
	Text,
	type RuleSet,
} from '@byteever/ui';
import { check, Icon, listFilter, sparkles, zap } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { vars } from '../../app';
import { Back, Upgrade } from '../../components';
import { CONFIG } from './config';
import { RULES } from './fixtures';

const EMPTY: RuleSet = { match: 'all', rules: [] };

const BENEFITS = [
	__(
		'Combine as many conditions as the situation needs',
		'wc-min-max-quantities'
	),
	__(
		'Different limits for guests, members and wholesale buyers',
		'wc-min-max-quantities'
	),
	__(
		'Mixed cases, with every matching product counted together',
		'wc-min-max-quantities'
	),
	__(
		'Your own wording for the messages shoppers see',
		'wc-min-max-quantities'
	),
];

export default function RuleEdit() {
	const { rule } = useParams( { strict: false } );

	return <RuleForm key={ rule } id={ String( rule ) } />;
}

type RuleFormProps = {
	id: string;
};

/**
 * Adds or edits one rule.
 *
 * @since 3.0.0
 * @param {RuleFormProps} props    Component props.
 * @param {string}        props.id Rule id, or `new` to add one.
 * @return {Element} The form.
 */
function RuleForm( { id }: RuleFormProps ) {
	const record = RULES.find( ( rule ) => String( rule.id ) === id );
	const [ offer, setOffer ] = useState( false );
	const [ name, setName ] = useState( record?.name ?? '' );
	const [ priority, setPriority ] = useState(
		String( record?.priority ?? 10 )
	);
	const [ active, setActive ] = useState( 'inactive' !== record?.status );
	const [ conditions, setConditions ] = useState< RuleSet >(
		record?.conditions ?? EMPTY
	);
	const [ actions, setActions ] = useState< RuleSet >(
		record?.actions ?? EMPTY
	);

	return (
		<Page
			maxWidth="narrow"
			visual={
				<Back
					to="/rules"
					label={ __( 'Back to rules', 'wc-min-max-quantities' ) }
				/>
			}
			title={
				record
					? __( 'Edit rule', 'wc-min-max-quantities' )
					: __( 'Add rule', 'wc-min-max-quantities' )
			}
			actions={
				<Stack gap="md" align="center">
					<Switch
						title={ __( 'Active', 'wc-min-max-quantities' ) }
						checked={ active }
						onChange={ setActive }
					/>
					{ vars.isPro ? (
						<Button variant="solid" tone="primary">
							{ __( 'Save changes', 'wc-min-max-quantities' ) }
						</Button>
					) : (
						<Button
							variant="solid"
							tone="promo"
							icon={ sparkles }
							onClick={ () => setOffer( true ) }
						>
							{ __( 'Upgrade to save', 'wc-min-max-quantities' ) }
						</Button>
					) }
				</Stack>
			}
		>
			{ offer && (
				<Upgrade
					title={ __(
						'Your rule is ready. Put it to work.',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Pro saves it and holds every order to it, on the product page, in the cart and at checkout.',
						'wc-min-max-quantities'
					) }
					medium="rules"
					content="save"
					onClose={ () => setOffer( false ) }
				>
					<Stack vertical gap="sm" align="start">
						{ BENEFITS.map( ( benefit ) => (
							<Stack key={ benefit } gap="sm" align="start">
								<Text intent="promo">
									<Icon icon={ check } size={ 16 } />
								</Text>
								<Text>{ benefit }</Text>
							</Stack>
						) ) }
					</Stack>
				</Upgrade>
			) }
			<Stack vertical gap="lg">
				<Card>
					<Flex gap="md" align="end">
						<Flex.Item grow={ 1 }>
							<Field
								label={ __( 'Name', 'wc-min-max-quantities' ) }
								controlProps={ {
									value: name,
									onChange: setName,
								} }
							/>
						</Flex.Item>
						<Flex.Item basis={ 96 }>
							<Field
								label={ __(
									'Priority',
									'wc-min-max-quantities'
								) }
								render={ <NumberInput min={ 0 } /> }
								controlProps={ {
									value: priority,
									onChange: setPriority,
								} }
							/>
						</Flex.Item>
					</Flex>
				</Card>
				<Card title={ __( 'Conditions', 'wc-min-max-quantities' ) }>
					<Conditions
						fields={ CONFIG.conditions }
						maxCount={ Object.keys( CONFIG.conditions ).length }
						addLabel={ __(
							'Add a condition',
							'wc-min-max-quantities'
						) }
						removeLabel={ __(
							'Remove this condition',
							'wc-min-max-quantities'
						) }
						empty={
							<Empty
								size="small"
								image={
									<Icon
										icon={ listFilter }
										strokeWidth={ 1.5 }
									/>
								}
								title={ __(
									'No conditions yet',
									'wc-min-max-quantities'
								) }
								description={ __(
									'Add a condition to choose when this rule applies.',
									'wc-min-max-quantities'
								) }
							/>
						}
						value={ conditions }
						onChange={ setConditions }
					/>
				</Card>
				<Card title={ __( 'Actions', 'wc-min-max-quantities' ) }>
					<Conditions
						fields={ CONFIG.actions }
						maxCount={ Object.keys( CONFIG.actions ).length }
						match="and"
						addLabel={ __(
							'Add an action',
							'wc-min-max-quantities'
						) }
						removeLabel={ __(
							'Remove this action',
							'wc-min-max-quantities'
						) }
						empty={
							<Empty
								size="small"
								image={
									<Icon icon={ zap } strokeWidth={ 1.5 } />
								}
								title={ __(
									'No actions yet',
									'wc-min-max-quantities'
								) }
								description={ __(
									'Add an action to set the limits.',
									'wc-min-max-quantities'
								) }
							/>
						}
						value={ actions }
						onChange={ setActions }
					/>
				</Card>
			</Stack>
		</Page>
	);
}
