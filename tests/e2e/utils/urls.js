const urls = {
	settings: ( tab = 'general' ) =>
		`admin.php?page=wc-min-max-quantities&tab=${ tab }`,
	editProduct: ( id ) => `post.php?post=${ id }&action=edit`,
	newCategory: 'edit-tags.php?taxonomy=product_cat&post_type=product',
	editCategory: ( id ) =>
		`term.php?taxonomy=product_cat&tag_ID=${ id }&post_type=product`,
	plugins: 'plugins.php',
	shop: '/?post_type=product',
};

module.exports = { urls };
