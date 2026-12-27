declare module '*.scss';

interface Window {
	wcmmq_admin_vars: {
		name: string;
		slug: string;
		version: string;
		rest: { namespace: string };
		assetsUrl: string;
		isPro: boolean;
		canInstallAccounting: boolean;
		upgradeUrl: string;
		docsUrl: string;
	};
}
