CREATE TABLE tt_content (
    tx_sitepackage_xsnapshot mediumtext,
    KEY site_blog_tag (tx_blog_tag_content, sorting),
    KEY site_blog_category (tx_blog_category_content, sorting)
);
