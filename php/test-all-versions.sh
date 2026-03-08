#!/bin/bash
# Test typeid-php across multiple PHP versions using Docker
set -e

cd "$(dirname "$0")"

VERSIONS=("8.1" "8.2" "8.3" "8.4")
FAILED=0

for VERSION in "${VERSIONS[@]}"; do
    echo ""
    echo "======================================"
    echo "  Testing PHP ${VERSION}"
    echo "======================================"
    echo ""

    if docker build \
        --build-arg PHP_VERSION="${VERSION}" \
        -f Dockerfile.test \
        -t "typeid-php-test:${VERSION}" \
        . && \
       docker run --rm \
        -v "$(pwd)/../spec:/spec:ro" \
        "typeid-php-test:${VERSION}"; then
        echo "PHP ${VERSION}: PASSED"
    else
        echo "PHP ${VERSION}: FAILED"
        FAILED=1
    fi
done

echo ""
echo "======================================"
if [ $FAILED -eq 0 ]; then
    echo "  All PHP versions passed!"
else
    echo "  Some versions failed!"
    exit 1
fi
