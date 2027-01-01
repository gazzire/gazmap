import 'package:flutter_test/flutter_test.dart';
import 'package:gazmap/services/settings.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('localizacao ao vivo: nenhum endereco de fabrica, cada um usa o seu', () async {
    SharedPreferences.setMockInitialValues({});
    await Settings.instance.load();
    expect(Settings.instance.liveServer, '');
    await Settings.instance.setStr('liveServer', 'meusite.com');
    expect(Settings.instance.liveServer, 'https://meusite.com');
  });
}
