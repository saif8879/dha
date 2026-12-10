import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:dhanode_app/core/models/user_model.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/features/leads/data/lead_model.dart';

void main() {
  group('Data Models Unit Tests', () {
    test('UserModel serialization and permission check', () {
      final user = UserModel(
        id: '101',
        name: 'Rahul Sharma',
        email: 'rahul@business.com',
        role: 'owner',
        permissions: ['leads.view', 'leads.create'],
      );

      expect(user.hasPermission('leads.view'), isTrue);
      expect(user.hasPermission('leads.create'), isTrue);
      expect(user.hasPermission('billing.manage'), isTrue); // Owner has full access

      final json = user.toJson();
      expect(json['name'], 'Rahul Sharma');
      expect(json['role'], 'owner');
    });

    test('BusinessModel & BranchModel parsing', () {
      final json = {
        'id': '1',
        'name': 'Apex Auto Services',
        'industry': 'Automobile',
        'is_default': true,
        'profile_completion': 75.0,
      };

      final biz = BusinessModel.fromJson(json);
      expect(biz.id, '1');
      expect(biz.name, 'Apex Auto Services');
      expect(biz.isDefault, isTrue);
      expect(biz.profileCompletionPercentage, 75.0);
    });

    test('LeadModel status and deal value mapping', () {
      final json = {
        'id': 'L01',
        'business_id': '1',
        'name': 'Rajesh Khanna',
        'phone': '9820123456',
        'status': 'QUALIFIED',
        'source': 'WHATSAPP',
        'deal_value': '45000',
        'priority': 'HIGH',
      };

      final lead = LeadModel.fromJson(json);
      expect(lead.id, 'L01');
      expect(lead.status, 'qualified');
      expect(lead.source, 'whatsapp');
      expect(lead.dealValue, 45000.0);
      expect(lead.priority, 'high');
    });
  });
}
