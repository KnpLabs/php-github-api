## References API
[Back to the navigation](../README.md)

Wraps [GitHub Git References API](https://docs.github.com/rest/git/refs).

### List all references
```php
$references = $client->api('gitData')->references()->all('KnpLabs', 'php-github-api');
```

### List Matching references
```php
$references = $client->api('gitData')->references()->matching('KnpLabs', 'php-github-api', 'heads/branchName'); // use 'tags/tagName' for third argument if ref is tag
```

### Show a reference

```php
$reference = $client->api('gitData')->references()->show('KnpLabs', 'php-github-api', 'heads/featureA');
```

The reference must match exactly, otherwise a `Github\Exception\RuntimeException` (404 Not Found) is thrown. Use `matching()` to look up references by prefix.

### Create a reference

```php
$referenceData = ['ref' => 'refs/heads/featureA', 'sha' => '839e5185da9434753db47959bee16642bb4f2ce4'];
$reference = $client->api('gitData')->references()->create('KnpLabs', 'php-github-api', $referenceData);
```

### Update a reference

```php
$referenceData = ['sha' => '839e5185da9434753db47959bee16642bb4f2ce4', 'force' => false ]; //Force is default false
$reference = $client->api('gitData')->references()->update('KnpLabs', 'php-github-api', 'heads/featureA', $referenceData);
```

### Delete a reference

```php
$client->api('gitData')->references()->remove('KnpLabs', 'php-github-api', 'heads/featureA');
```

### List all branches
```php
$references = $client->api('gitData')->references()->branches('KnpLabs', 'php-github-api');
```

### List all tags
```php
$references = $client->api('gitData')->references()->tags('KnpLabs', 'php-github-api');
```
