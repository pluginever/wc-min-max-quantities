export type Message = {
	id: string;
	title: string;
	text: string;
	placeholders: string[];
};

export type Placeholder = {
	label: string;
	example: string;
};
