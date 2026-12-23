CREATE TABLE fe_users (
    gender int unsigned DEFAULT 5 NOT NULL
);

CREATE TABLE tt_content (
    tx_sitepackage_xsnapshot mediumtext,
    KEY site_blog_tag (tx_blog_tag_content, sorting),
    KEY site_blog_category (tx_blog_category_content, sorting)
);

# Autotranslate defines a signed fallback UID for installations without News.
# Keep the existing TYPO3 News primary key and its full unsigned range.
CREATE TABLE tx_news_domain_model_news (
    uid int unsigned NOT NULL AUTO_INCREMENT
);

CREATE TABLE tx_sitepackage_publicsite (
    uid int unsigned NOT NULL AUTO_INCREMENT,
    slug varchar(180) DEFAULT '' NOT NULL,
    title varchar(500) DEFAULT '' NOT NULL,
    domain varchar(255) DEFAULT '' NOT NULL,
    site_url text NOT NULL,
    associations int unsigned DEFAULT 0 NOT NULL,
    verified smallint unsigned DEFAULT 0 NOT NULL,
    profile mediumtext NOT NULL,
    PRIMARY KEY (uid),
    UNIQUE KEY public_site_slug (slug)
);

# Localized descriptions of the purchased configuration at checkout.
CREATE TABLE tx_wscommerce_order_item (
    tx_sitepackage_nook_copy text
);
