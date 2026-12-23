import 'package:flutter_test/flutter_test.dart';
import 'package:isp_mobile/api.dart';

void main() {
  test('the mobile client accepts a plain HTTPS server origin', () {
    expect(Api.validServer('https://isp.example'), isTrue);
    expect(Api.validServer('https://isp.example:8443/'), isTrue);
  });

  test('a remote server requires HTTPS and a standalone origin', () {
    expect(Api.validServer('http://isp.example'), isFalse);
    expect(Api.validServer('https://isp.example/customer'), isFalse);
    expect(Api.validServer('https://isp.example/?language=en'), isFalse);
  });
}
