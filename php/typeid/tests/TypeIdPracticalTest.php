<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\Exception\InvalidPrefixException;
use TypeId\Exception\InvalidSuffixException;
use TypeId\Exception\InvalidTypeIdStringException;
use TypeId\Exception\TypeIdException;
use TypeId\TypeId;

/**
 * Practical usage tests inspired by the Buttondown TypeID migration blog post.
 *
 * Tests real-world patterns:
 * - Self-describing identifiers (prefix carries type context)
 * - Backward compatibility (accepting both UUID and TypeID formats)
 * - Normalize/round-trip (parse -> extract UUID -> reconstruct)
 * - K-sortability preservation
 * - Cross-entity type safety
 * - JSON serialization for API responses
 *
 * @see https://buttondown.com/blog/2026-03-01-how-we-migrate-typeID
 */
final class TypeIdPracticalTest extends TestCase
{
    // ---------------------------------------------------------------
    // Self-describing identifiers: "there's nothing telling you
    // whether that's a subscriber, an email, a tag, or a newsletter"
    // ---------------------------------------------------------------

    public function testPrefixCarriesTypeContext(): void
    {
        $subscriber = TypeId::generate('sub');
        $email = TypeId::generate('em');
        $tag = TypeId::generate('tag');
        $newsletter = TypeId::generate('nl');

        // Each ID self-describes what entity type it belongs to
        $this->assertSame('sub', $subscriber->prefix());
        $this->assertSame('em', $email->prefix());
        $this->assertSame('tag', $tag->prefix());
        $this->assertSame('nl', $newsletter->prefix());

        // String form makes it obvious what you're looking at
        $this->assertStringStartsWith('sub_', $subscriber->toString());
        $this->assertStringStartsWith('em_', $email->toString());
    }

    /**
     * Buttondown pattern: TypeIDAwareQuerySet intercepts queries and
     * normalizes IDs. This tests the normalize_id() equivalent.
     */
    public function testNormalizeIdPattern(): void
    {
        // Generate a TypeID the way an app would
        $typeId = TypeId::generate('user');
        $typeIdString = $typeId->toString();     // e.g. "user_01h455vb..."
        $uuidString = $typeId->uuid();           // e.g. "01890a5d-ac96-..."

        // normalize_id equivalent: accept TypeID string, extract UUID for DB
        $parsed = TypeId::parse($typeIdString);
        $normalizedUuid = $parsed->uuid();

        $this->assertSame($uuidString, $normalizedUuid);

        // Can also reconstruct from UUID
        $reconstructed = TypeId::fromUuid('user', $normalizedUuid);
        $this->assertTrue($typeId->equals($reconstructed));
    }

    /**
     * Buttondown pattern: both TypeID and raw UUID inputs work.
     * "Input always accepts both formats — zero breaking changes"
     */
    public function testAcceptBothFormats(): void
    {
        $original = TypeId::generate('sub');
        $typeIdStr = $original->toString();
        $uuidStr = $original->uuid();

        // Accept TypeID format
        $fromTypeId = TypeId::parse($typeIdStr);
        $this->assertSame($uuidStr, $fromTypeId->uuid());

        // Accept UUID format - reconstruct with known prefix
        $fromUuid = TypeId::fromUuid('sub', $uuidStr);
        $this->assertSame($uuidStr, $fromUuid->uuid());

        // Both resolve to the same underlying UUID
        $this->assertTrue($fromTypeId->equals($fromUuid));
    }

    // ---------------------------------------------------------------
    // API versioning: old clients get UUIDs, new clients get TypeIDs
    // ---------------------------------------------------------------

    public function testApiVersioningPattern(): void
    {
        $entity = TypeId::generate('em');

        // API v1 response: raw UUID
        $v1Response = ['id' => $entity->uuid()];

        // API v2+ response: TypeID string
        $v2Response = ['id' => $entity->toString()];

        // Client on v2 can parse the TypeID
        $parsed = TypeId::parse($v2Response['id']);
        $this->assertSame('em', $parsed->prefix());
        $this->assertSame($v1Response['id'], $parsed->uuid());
    }

    // ---------------------------------------------------------------
    // Cross-entity type safety
    // ---------------------------------------------------------------

    public function testCrossEntitySafety(): void
    {
        $userId = TypeId::generate('user');
        $orderId = TypeId::generate('order');

        // Even if both contain valid UUIDs, the prefix distinguishes them
        $this->assertNotSame($userId->prefix(), $orderId->prefix());

        // Parsing preserves the prefix, so you can check at runtime
        $parsed = TypeId::parse($userId->toString());
        $this->assertSame('user', $parsed->prefix());
        $this->assertNotSame('order', $parsed->prefix());
    }

    /**
     * If you receive an ID and expect a specific prefix, you can validate.
     */
    public function testPrefixValidation(): void
    {
        $userId = TypeId::generate('user');

        // Application-level check
        $parsed = TypeId::parse($userId->toString());
        $this->assertSame('user', $parsed->prefix());

        // Wrong prefix detection
        $orderId = TypeId::generate('order');
        $parsed2 = TypeId::parse($orderId->toString());
        $this->assertNotSame('user', $parsed2->prefix());
    }

    // ---------------------------------------------------------------
    // Round-trip integrity
    // ---------------------------------------------------------------

    /**
     * generate -> toString -> parse -> toString must be identical.
     */
    public function testGenerateParseRoundTrip(): void
    {
        $prefixes = ['user', 'sub', 'em', 'tag', 'nl', 'order', 'inv', 'prod', 'my_type', 'a_b_c'];

        foreach ($prefixes as $prefix) {
            $original = TypeId::generate($prefix);
            $str = $original->toString();
            $parsed = TypeId::parse($str);

            $this->assertSame($str, $parsed->toString(), "Round-trip failed for prefix '{$prefix}'");
            $this->assertSame($original->prefix(), $parsed->prefix());
            $this->assertSame($original->suffix(), $parsed->suffix());
            $this->assertSame($original->uuid(), $parsed->uuid());
            $this->assertSame($original->bytes(), $parsed->bytes());
        }
    }

    /**
     * fromUuid -> toString -> parse -> uuid must return the same UUID.
     */
    public function testFromUuidRoundTrip(): void
    {
        $uuid = '01890a5d-ac96-774b-bcce-b302099a8057';
        $tid = TypeId::fromUuid('user', $uuid);
        $parsed = TypeId::parse($tid->toString());

        $this->assertSame($uuid, $parsed->uuid());
        $this->assertSame('user', $parsed->prefix());
    }

    /**
     * fromBytes -> bytes must return identical bytes.
     */
    public function testFromBytesRoundTrip(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $bytes = random_bytes(16);
            $tid = TypeId::fromBytes('test', $bytes);
            $this->assertSame(bin2hex($bytes), bin2hex($tid->bytes()));
        }
    }

    // ---------------------------------------------------------------
    // K-sortability: IDs generated later sort after earlier ones
    // ---------------------------------------------------------------

    public function testKSortability(): void
    {
        $ids = [];
        for ($i = 0; $i < 10; $i++) {
            $ids[] = TypeId::generate('evt');
            usleep(1000); // 1ms gap
        }

        $strings = array_map(fn($id) => $id->toString(), $ids);

        for ($i = 1; $i < count($strings); $i++) {
            $this->assertGreaterThan(
                $strings[$i - 1],
                $strings[$i],
                "ID at index {$i} should sort after index " . ($i - 1)
            );
        }
    }

    // ---------------------------------------------------------------
    // JSON serialization for API responses
    // ---------------------------------------------------------------

    public function testJsonSerialization(): void
    {
        $user = TypeId::generate('user');
        $email = TypeId::generate('em');

        // Simulated API response
        $response = json_encode([
            'user_id' => $user,
            'email_id' => $email,
            'type' => 'notification',
        ]);

        $decoded = json_decode($response, true);

        // The IDs serialize as TypeID strings
        $this->assertSame($user->toString(), $decoded['user_id']);
        $this->assertSame($email->toString(), $decoded['email_id']);

        // They can be parsed back
        $parsedUser = TypeId::parse($decoded['user_id']);
        $this->assertSame('user', $parsedUser->prefix());
        $this->assertTrue($user->equals($parsedUser));
    }

    /**
     * JSON array of IDs (e.g. bulk operations with tag_ids).
     */
    public function testJsonBulkIds(): void
    {
        $tags = [];
        for ($i = 0; $i < 5; $i++) {
            $tags[] = TypeId::generate('tag');
        }

        $json = json_encode(['tag_ids' => $tags]);
        $decoded = json_decode($json, true);

        $this->assertCount(5, $decoded['tag_ids']);
        foreach ($decoded['tag_ids'] as $tagStr) {
            $parsed = TypeId::parse($tagStr);
            $this->assertSame('tag', $parsed->prefix());
        }
    }

    // ---------------------------------------------------------------
    // Foreign key patterns (Buttondown: every _id field needs handling)
    // ---------------------------------------------------------------

    public function testForeignKeyPattern(): void
    {
        $subscriber = TypeId::generate('sub');
        $referrer = TypeId::generate('sub');
        $email = TypeId::generate('em');

        // Simulated record with multiple TypeID foreign keys
        $record = [
            'id' => $email->toString(),
            'subscriber_id' => $subscriber->toString(),
            'referring_subscriber_id' => $referrer->toString(),
        ];

        // Each FK can be independently parsed and its type verified
        $parsedEmail = TypeId::parse($record['id']);
        $parsedSub = TypeId::parse($record['subscriber_id']);
        $parsedRef = TypeId::parse($record['referring_subscriber_id']);

        $this->assertSame('em', $parsedEmail->prefix());
        $this->assertSame('sub', $parsedSub->prefix());
        $this->assertSame('sub', $parsedRef->prefix());

        // Extract UUIDs for database queries
        $this->assertSame($subscriber->uuid(), $parsedSub->uuid());
        $this->assertSame($referrer->uuid(), $parsedRef->uuid());
    }

    // ---------------------------------------------------------------
    // Prefix with underscores (spec v0.3.0 feature)
    // ---------------------------------------------------------------

    public function testPrefixWithUnderscores(): void
    {
        $tid = TypeId::generate('my_custom_type');
        $this->assertSame('my_custom_type', $tid->prefix());

        // Parse correctly splits on the LAST underscore group
        $parsed = TypeId::parse($tid->toString());
        $this->assertSame('my_custom_type', $parsed->prefix());
        $this->assertTrue($tid->equals($parsed));
    }

    // ---------------------------------------------------------------
    // Error cases: what should be rejected
    // ---------------------------------------------------------------

    public function testRejectsEmptyString(): void
    {
        $this->expectException(TypeIdException::class);
        TypeId::parse('');
    }

    public function testRejectsInvalidPrefix(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate('INVALID');
    }

    public function testRejectsNumericPrefix(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate('123');
    }

    public function testRejectsPrefixStartingWithUnderscore(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate('_bad');
    }

    public function testRejectsPrefixEndingWithUnderscore(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate('bad_');
    }

    public function testRejectsPrefixTooLong(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate(str_repeat('a', 64));
    }

    public function testRejectsOverflowSuffix(): void
    {
        $this->expectException(TypeIdException::class);
        TypeId::parse('test_8zzzzzzzzzzzzzzzzzzzzzzzzz');
    }

    /**
     * Verify that max-length prefix (63 chars) works fine.
     */
    public function testMaxLengthPrefixWorks(): void
    {
        $prefix = str_repeat('a', 63);
        $tid = TypeId::generate($prefix);
        $this->assertSame($prefix, $tid->prefix());
        $this->assertSame(90, strlen($tid->toString())); // 63 + 1 + 26
    }

    // ---------------------------------------------------------------
    // Log readability (the "why" from Buttondown's migration)
    // ---------------------------------------------------------------

    public function testLogReadability(): void
    {
        $sub = TypeId::generate('sub');
        $em = TypeId::generate('em');

        // In a log line, you immediately know what each ID refers to
        $log = sprintf(
            'Sent email %s to subscriber %s',
            $em->toString(),
            $sub->toString()
        );

        $this->assertStringContainsString('em_', $log);
        $this->assertStringContainsString('sub_', $log);
    }
}
