# Eleanor PHP Library — Development Guidelines

## Philosophy

Eleanor PHP Library is a lightweight, framework-independent PHP toolbox, not an application framework.

Preserve its architecture, explicit behavior, compact implementation, and independence from external ecosystems.

Prefer removing unnecessary code over introducing new abstractions.

## PHP compatibility

- Target PHP 8.6 or higher.
- Use modern native PHP features when they simplify the implementation.
- Do not introduce compatibility layers for older PHP versions.
- Do not introduce deprecated functionality.
- Do not adopt new syntax merely for the sake of using it.

## Architecture

- Keep Composer optional.
- Preserve the existing namespace-aware autoloader.
- Avoid mandatory routing, dependency injection containers, and framework-controlled application lifecycles.
- Keep public APIs stable within a release series. For a new major release, prefer a justified and documented breaking change over a compatibility layer.
- Prefer lazy initialization for expensive objects. Keep failure handling at the operation responsible for the failure when possible.
- Keep application-specific state and maintenance policies in the application.
- Introduce external dependencies only when native PHP cannot provide a reasonable solution.

## Coding style

Follow the formatting and conventions of the surrounding code.

- Use tabs for indentation.
- Use compact expressions and parameter declarations.
- Preserve the existing brace style.
- Use `#` for single-line implementation comments.
- Use natural technical English for comments and PHPDoc.
- Preserve the project's method naming conventions.
- Prefer concise variable names, normally no longer than eight characters.
- Preserve established abbreviations and domain terminology.
- Do not reformat unrelated code.

Use native PHP types instead of redundant PHPDoc annotations whenever possible, while retaining useful behavioral descriptions.

## Performance

- Avoid unnecessary allocations, intermediate arrays, and repeated operations.
- Avoid unnecessary filesystem access and database queries.
- Prefer native language constructs over equivalent userland implementations.
- Do not claim performance improvements without evidence.
- Do not sacrifice correctness for micro-optimizations.

## Error handling

Preserve the existing exception classification and logging infrastructure.

Respect documented return-value contracts. An unsuccessful operation does not necessarily require an exception.

Do not introduce additional error-handling layers without a concrete reason.

## Documentation

- Keep documentation consistent with actual implementation.
- Maintain English and Russian README files separately.
- Avoid duplicating information across directory-level README files.
- Describe behavior, intent, and non-obvious constraints rather than restating the implementation.
- Keep PHPDoc concise and use imperative descriptions such as "Get", "Create", "Return", and "Generate".
- Describe boolean parameters using "Whether..." where appropriate.

## Code review

Distinguish confirmed defects, potential risks, and optional improvements.

- Explain the practical consequences of identified problems.
- Prefer minimal, targeted fixes.
- Respect intentional architectural decisions.
- Do not propose speculative abstractions or large rewrites without justification.
- Verify language-specific behavior against documentation for the target PHP version.
- Clearly distinguish executed tests from static analysis.
- Do not claim successful execution on a PHP version that was not actually used.

Improve Eleanor PHP Library without turning it into another project.