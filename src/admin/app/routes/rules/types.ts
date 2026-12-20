/**
 * External dependencies
 */
import type { DataTableKey, RuleSet } from '@byteever/ui';

export type Rule = {
	id: number;
	name: string;
	priority: number;
	status: 'active' | 'inactive';
	conditions?: RuleSet;
	actions?: RuleSet;
};

export type Action = 'add' | 'edit' | 'duplicate' | 'delete';

export type OnAction = (
	action: Action,
	ids?: DataTableKey[]
) => Promise< unknown >;
