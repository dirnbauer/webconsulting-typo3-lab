Tracker: Bug · Project: TYPO3 Core · Category: Install Tool (Extension Scanner) · TYPO3 version: 14.3 · PHP: 8.4
(drafted by the film run on 2026-12-05; not filed)

Subject: Extension Scanner reports configurePlugin() without $pluginType as a strong match

Since #105538 the fifth argument $pluginType of ExtensionUtility::configurePlugin() can be omitted
(Important-105538-ListTypeAndSubTypes.rst; the code sets `$pluginType ??= 'CType'`). The scanner's
MethodArgumentRequiredStaticMatcher configuration still requires five arguments, so every call
that follows the migration is reported as a strong match.

Steps to reproduce
1. TYPO3 14.3.12, an extension whose ext_localconf.php calls
   ExtensionUtility::configurePlugin('powermail_cond', 'Pi1', [...], [...]);
2. Admin Tools > Upgrade > Scan Extension Files.

Actual: STRONG  ext_localconf.php:18 Method "configurePlugin()" needs at least 5 arguments.
Expected: no match; only passing 'list_type' is to be reported (MethodCallArgumentValueMatcher).

A patch with a unit test (fails without the fix, passes with it) is prepared.
