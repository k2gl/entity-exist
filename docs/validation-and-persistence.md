# Validating entity references and uniqueness

Use `AssertEntityExist` on a submitted foreign reference when the referenced row
must already be present. For a pair of values that must identify the same row,
use `AssertCompositeEntityExist` on the command or DTO and specify both fields.

Use `AssertEntityNotExist` to provide a useful validation message when a submitted
value already exists. Two concurrent requests can both pass this check before
either writes to the database. Enforce uniqueness with a database constraint as
well, and handle a unique constraint violation at the persistence boundary.

For required fields, combine the entity constraints with Symfony's `NotBlank` or
`NotNull` as appropriate. The entity checks skip empty values. If the application
uses tenant-specific data, include the tenant reference in the composite criteria
and apply the application's authorization policy before accepting the operation.

See the [README](../README.md#usage) for constraint attributes and
[violation codes](../README.md#violation-codes) for mapping validation errors.
