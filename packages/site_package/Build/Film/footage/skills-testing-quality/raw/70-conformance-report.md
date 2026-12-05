# TYPO3 Extension Conformance Report

**Generated:** $(date -u +"%Y-%m-%d %H:%M:%S UTC")
**Project:** $(basename "$(pwd)")

## Standards Checked

This conformance check validates your extension against the following standards:

| Standard | Version/Specification |
|----------|----------------------|
| **TYPO3 Core** | 14.3 LTS (default/gold standard) |
| **PHP** | 8.3 / 8.4 / 8.5 |
| **Coding Style** | PSR-12 (Extended Coding Style) |
| **Architecture** | Dependency Injection (PSR-11), PSR-14 Events, PSR-15 Middleware |
| **Testing** | PHPUnit 10+, TYPO3 Testing Framework |
| **Documentation** | reStructuredText (RST), TYPO3 Documentation Standards |

**Reference Documentation:**
- [TYPO3 Extension Architecture](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ExtensionArchitecture/)
- [TYPO3 Coding Guidelines](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/CodingGuidelines/)
- [PHP Architecture](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/PhpArchitecture/)
- [Testing Standards](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/Testing/)

---

## Summary

| Category | Score | Status |
|----------|-------|--------|
## 1. File Structure Conformance

### Required Files

- ✅ composer.json present
- ⚠️  ext_emconf.php missing (required for TER publication)
- ✅ Documentation/ directory present (details in Documentation check)

### Directory Structure

- ✅ Classes/ directory present
  - ✅ Classes/Domain/Model/ found
- ✅ Configuration/ directory present
  - ✅ Configuration/Services.yaml found
  - ✅ Configuration/Backend/ found
- ✅ Resources/ directory present
  - ✅ Resources/Private/ and Resources/Public/ properly separated
- ✅ Tests/ directory present
  - ✅ Tests/Unit/ found
  - ✅ Tests/Functional/ found

### Anti-Patterns Check

- ✅ No PHP files in root (except ext_* files)

---

## Documentation Structure

> Note: For comprehensive RST validation, use the typo3-docs skill

### Required Files

- ✅ Documentation/Index.md present (Markdown mode)
- ❌ No documentation config (need guides.xml)

### Structure

- ✅ All subdirectories have Index.rst
- ℹ️  No Documentation/Images/ (optional)

---

## 2. Coding Standards Conformance

**Total PHP files:** 30

### Strict Types Declaration

- ✅ All files have declare(strict_types=1)

### Array Syntax

- ❌ 37 instances of old array() syntax (should use [])

### Namespace Structure

- ✅ All files have namespace declaration

### PHPDoc Comments

- ⚠️  11 classes missing PHPDoc comments

### Naming Conventions

- ✅ Class naming follows UpperCamelCase convention

### Indentation

- ✅ No tabs found (using spaces for indentation)

### Use Statements

- ⚠️  35 duplicate use statements found

### Summary

- ⚠️  **Coding standards: ISSUES FOUND**

---

## 3. PHP Architecture Conformance

### Dependency Injection Configuration

- ✅ Configuration/Services.yaml present
  - ✅ Autowiring enabled
  - ✅ Autoconfiguration enabled

### Prohibited Pattern Detection (Zero Tolerance)

- ❌ **CRITICAL:** 16 instances of $GLOBALS access found
  - $GLOBALS['TCA'] → Use TcaSchemaFactory
  - $GLOBALS['BE_USER'] → Use Context API
  - $GLOBALS['TSFE'] → Use PSR-7 Request or DI
  - $GLOBALS['TYPO3_CONF_VARS'] → Use ExtensionConfiguration

Classes/Backend/Access.php:33:        $user = $GLOBALS['BE_USER'] ?? null;
Classes/Backend/Labels.php:35:        $language = $GLOBALS['LANG'] ?? null;
Classes/Backend/Labels.php:39:        $user = $GLOBALS['BE_USER'] ?? null;
Classes/Http/PreviewGuard.php:45:        $user = $GLOBALS['BE_USER'] ?? null;
Classes/Domain/MetaProvider.php:63:        $tca = Cast::map($GLOBALS['TCA'][FormRepository::FIELD] ?? []);
Classes/Domain/MetaProvider.php:145:        $items = Cast::listOfMaps(Cast::map(Cast::map(Cast::map(Cast::map($GLOBALS['TCA'][FormRepository::FIELD] ?? [])['columns'] ?? [])['validation'] ?? [])['config'] ?? [])['items'] ?? []);
Classes/Domain/MetaProvider.php:171:        $items = Cast::listOfMaps(Cast::map(Cast::map(Cast::map(Cast::map($GLOBALS['TCA'][FormRepository::RULE] ?? [])['columns'] ?? [])['ops'] ?? [])['config'] ?? [])['items'] ?? []);
Classes/Domain/MetaProvider.php:210:        return isset(Cast::map(Cast::map($GLOBALS['TCA'][FormRepository::RULE] ?? [])['columns'] ?? [])['tx_webconjev_decision']);
Classes/Domain/MetaProvider.php:266:        $order = isset($GLOBALS['TCA'][$table]['ctrl']['sortby']) ? Cast::string($GLOBALS['TCA'][$table]['ctrl']['sortby']) : 'uid';
Classes/Domain/MetaProvider.php:284:        $config = Cast::map(Cast::map(Cast::map(Cast::map($GLOBALS['TCA'][$table] ?? [])['columns'] ?? [])[$column] ?? [])['config'] ?? []);
- ❌ **CRITICAL:** 3 prohibited instances of GeneralUtility::makeInstance() found
  - Use constructor dependency injection instead
  - Allowed only in: Form/Element/, Task/ directories

Classes/Preview/PreviewRenderer.php:67:        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
Classes/Command/SetupStorageCommand.php:144:        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
Classes/Domain/FormWriter.php:568:        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);

### Dependency Injection Patterns

- ✅ 21 classes use constructors (potential DI)

### Event System

- ⚠️  No Classes/Event/ directory found
- ⚠️  No Classes/EventListener/ directory found

### Extbase Architecture

- ✅ 1 domain models found
- ℹ️  No Classes/Domain/Repository/ (not using Extbase repositories)

### Middleware

- ✅ Configuration/RequestMiddlewares.php present

### Summary

- ⚠️  **PHP Architecture: ISSUES FOUND**

---

## 4. Testing Standards Conformance

### Test Infrastructure

- ✅ Tests/ directory present

### PHPUnit Configuration

- ✅ Unit test configuration found
- ✅ Functional test configuration found

### Unit Tests

- ✅ Tests/Unit/ directory present
  - **7 unit test files found**

### Functional Tests

- ✅ Tests/Functional/ directory present
  - **5 functional test files found**
  - ✅ Tests/Functional/Fixtures/ found (1 fixture files)

### E2E Tests (Playwright)

- ℹ️  Playwright E2E tests not found (optional, recommended for backend modules)

### Test Coverage Estimate

- **Total Classes:** 30
- **Total Tests:** 12
- **Test Ratio:** 40%
  - ❌ Low test coverage (<50%)

### Testing Framework Dependency

- ✅ typo3/testing-framework in composer.json
- ✅ phpunit/phpunit in composer.json

### Summary

- ⚠️  **Testing Standards: ISSUES FOUND**

---


---

## 5. Best Practices Assessment

### Project Infrastructure
- **README.md:** ✅ Present
- **LICENSE:** ❌ Missing
- **.editorconfig:** ⚠️  Missing
- **.gitignore:** ✅ Present

### Code Quality Tools
- **php-cs-fixer:** ⚠️  Not configured
- **phpstan:** ✅ Configured
- **rector:** ℹ️  Not configured

### CI/CD Pipeline
- **GitHub Actions:** ⚠️  Not found
- **GitLab CI:** ℹ️  Not found

---

## Overall Assessment

**Total Score: 58/100**

### ⚠️  FAIR Conformance Level

Your TYPO3 extension requires significant improvements to meet TYPO3 standards.

**Priority Actions:**
1. Fix critical file structure issues
2. Migrate deprecated patterns (GeneralUtility::makeInstance, $GLOBALS)
3. Add comprehensive testing infrastructure
4. Improve code quality (strict types, PHPDoc, PSR-12)
5. Add project infrastructure (CI/CD, quality tools)

**Timeline:** 4-8 weeks for comprehensive improvements

---

## Quick Action Checklist

### High Priority (Fix Now)





### Medium Priority (Fix Soon)
- [ ] Add declare(strict_types=1) to all PHP files
- [ ] Replace array() with [] short syntax
- [ ] Add unit tests for untested classes


### Low Priority (Improve When Possible)
- [ ] Configure PHP CS Fixer

- [ ] Set up CI/CD pipeline (GitHub Actions)
- [ ] Improve PHPDoc comments coverage
- [ ] Add .editorconfig for consistent formatting

---

## Resources

- **TYPO3 Extension Architecture:** https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ExtensionArchitecture/
- **Coding Guidelines:** https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/CodingGuidelines/
- **Dependency Injection:** https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/DependencyInjection/
- **Testing Documentation:** https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/Testing/
- **Tea Extension (Best Practice):** https://github.com/TYPO3BestPractices/tea

---

*Report generated by TYPO3 Extension Conformance Checker*
