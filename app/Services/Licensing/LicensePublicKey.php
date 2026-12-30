<?php

namespace App\Services\Licensing;

/**
 * Public half of the license signing key.
 *
 * The matching private key lives only on the operator's PC and is never
 * included in the client build. In a production build this class lives in
 * app/ and should be encoded (e.g. ionCube) together with the rest of app/.
 */
final class LicensePublicKey
{
    public static function pem(): string
    {
        return <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEAz5XCfUiFB+BHNAvUSf9T
vnwGMyUZyFbHNL5yWlpftksnZALguSZypQ60/dUVXVhiAhoh4bH5dykbZIDqEza9
fW2+abtOfH1vo1hR15dqtOoqS4hJG7k3tEsL60fH9R/vbIO16xRKoIbwJqCUFG18
gaHTTRIkP/UCiby7+ij2T0Koh8Q8ak4D+3myStI3lldQKm6rQgx0N/7V1J4Zri4E
cB9bBf1PIW09726nfhJ8hoZaxqWjNks2m/DeilT4cE5EjHbPv3RjrOIwOpkjiUmp
YxlvA6b5Eo9k1SswtwC/rt97b57BQxqLu9MOn+JcbJX1RSM+yE11d1xUNhkvY9dz
0RFyfeAJJRlA/cEZcQ2GCLEBaiaXz5PbxahtSmMswKz7CWYs3J9D8H4d+F3+7uf2
VhzZbneE629v6QglUrpdEpPbnYAodDwNmhPEBRRNjbAl0n3uCajfL2iuEEccX45N
vJv60+vBu7A1RHhzXmRuj7uP/7KbdGjDj9gNSC0gB/NtAgMBAAE=
-----END PUBLIC KEY-----
PEM;
    }
}
