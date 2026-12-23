import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:uuid/uuid.dart';

typedef RowData = Map<String, dynamic>;

class ApiError implements Exception {
  final String message;
  final int status;
  ApiError(this.message, [this.status = 0]);
  @override
  String toString() => message;
}

class Api {
  Api(this.area);
  final String area;
  final storage = const FlutterSecureStorage();
  String server = '', token = '', language = 'bn';
  VoidCallback? expired;
  String t(String bn, String en) => language == 'bn' ? bn : en;

  static bool validServer(String input) {
    final u = Uri.tryParse(input);
    if (u == null || u.host.isEmpty || u.userInfo.isNotEmpty || u.hasQuery || u.hasFragment || !['', '/'].contains(u.path)) return false;
    return u.scheme == 'https' || (!kReleaseMode && u.scheme == 'http' && ['localhost','127.0.0.1','10.0.2.2'].contains(u.host));
  }

  Future<void> restore() async {
    const configured = String.fromEnvironment('ISP_SERVER');
    final saved = await storage.read(key: 'server') ?? '';
    server = configured.isNotEmpty ? configured : saved;
    language = await storage.read(key: 'language') ?? 'bn';
    if (server == saved && validServer(server)) token = await storage.read(key: 'token') ?? '';
  }

  Future<void> signIn(String value) async {
    await storage.delete(key: 'pending');
    await storage.write(key: 'server', value: server);
    await storage.write(key: 'token', value: value);
    token = value;
  }
  Future<void> forget() async {
    token='';
    await storage.delete(key:'token');
    await storage.delete(key:'pending');
  }

  Future<http.Response> request(String path, {String method='GET', RowData? data, String? id, Uint8List? photo, String? filename}) async {
    if (!validServer(server)) throw ApiError(t('সঠিক HTTPS সার্ভার ঠিকানা দিন।','Enter the HTTPS server address.'));
    final uri=Uri.parse('${server.replaceFirst(RegExp(r'/$'), '')}/api/v1/$area/$path');
    final headers={'Accept':'application/json','Accept-Language':language,if(token.isNotEmpty)'Authorization':'Bearer $token',if(id!=null)'Idempotency-Key':id};
    final client=http.Client();
    late http.Response response;
    try {
      final http.BaseRequest req;
      if(photo!=null){
        final m=http.MultipartRequest(method,uri)..fields.addAll((data??{}).map((k,v)=>MapEntry(k,'$v')));
        m.files.add(http.MultipartFile.fromBytes('photos[]',photo,filename:filename??'photo.jpg')); req=m;
      } else {
        final r=http.Request(method,uri);
        if(data!=null){r.headers['Content-Type']='application/json';r.body=jsonEncode(data);}
        req=r;
      }
      req.followRedirects=false;
      req.headers.addAll(headers);
      response=await client.send(req).then(http.Response.fromStream).timeout(const Duration(seconds:40));
    } catch (_) {
      throw ApiError(t('সার্ভারে পৌঁছানো যায়নি। সংযোগ দেখে আবার চেষ্টা করুন।','Could not reach the server. Check your connection and retry.'));
    } finally {client.close();}
    if(response.statusCode < 200 || response.statusCode >= 300){
      if(response.statusCode==401 && token.isNotEmpty){await forget();expired?.call();}
      String message=t('অনুরোধ সম্পন্ন হয়নি।','Request could not be completed.');
      try {
        final result=jsonDecode(utf8.decode(response.bodyBytes));
        final errors=result['errors'];
        if(errors is Map && errors.isNotEmpty){ message='${errors.values.first.first}'; }
        else if(result['message'] is String && (result['message'] as String).isNotEmpty){message=result['message'];}
      } catch (_) {}
      throw ApiError(message,response.statusCode);
    }
    return response;
  }

  Future<dynamic> json(String path,{String method='GET',RowData? data,Uint8List? photo,String? filename}) async =>
    jsonDecode(utf8.decode((await request(path,method:method,data:data,photo:photo,filename:filename)).bodyBytes));

  // Keep the request ID for a manual retry when a write response is lost.
  Future<RowData> write(String path, RowData data) async {
    final signature=jsonEncode([path,data]);
    final saved=await storage.read(key:'pending');
    final pending=saved==null ? <String,dynamic>{} : jsonDecode(saved) as RowData;
    final id=pending[signature] as String? ?? const Uuid().v4();
    pending[signature]=id;await storage.write(key:'pending',value:jsonEncode(pending));
    try {
      final result=await request(path,method:'POST',data:data,id:id);
      pending.remove(signature);
      await storage.write(key:'pending',value:jsonEncode(pending));
      return jsonDecode(utf8.decode(result.bodyBytes)) as RowData;
    } on ApiError catch(e){
      if(e.status>=400 && e.status<500 && e.status!=401){pending.remove(signature);await storage.write(key:'pending',value:jsonEncode(pending));}
      rethrow;
    }
  }
}
